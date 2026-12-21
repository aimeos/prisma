<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Cohere as CohereBase;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Values\RateLimit;


class Cohere extends CohereBase implements Stream, Structure, Vectorize, Write
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p', 'top_k', 'frequency_penalty', 'presence_penalty'] );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options, true ) );
    }


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p', 'top_k', 'frequency_penalty', 'presence_penalty'] );
        $options['response_format'] = [
            'type' => 'json_object',
            'json_schema' => $this->jsonSchema( $schema->toArray() ),
        ];

        $response = $this->generate(
            $this->messages( $this->content( $prompt, $files ) ),
            $options
        );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $allowed = $this->allowed( $options, ['input_type', 'embedding_types', 'truncate', 'max_tokens'] );
        $request = [
            'model' => $this->modelName( 'embed-v5.0-pro' ),
            'texts' => array_values( $texts ),
            'input_type' => 'search_document',
            'output_dimension' => $size ?: 1536,
            ...$allowed,
        ] + ['embedding_types' => ['float']];

        return $this->embed( $request, 'input_tokens' );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p', 'top_k', 'frequency_penalty', 'presence_penalty'] );

        return $this->generate(
            $this->messages( $this->content( $prompt, $files ) ),
            $options
        );
    }


    /**
     * Returns the JSON Schema adapted to Cohere's structured output requirements.
     *
     * Cohere closes objects and requires every object to declare at least one
     * required field, so objects without one fall back to requiring all properties.
     *
     * @param array<string, mixed> $schema JSON Schema definition
     * @return array<string, mixed> Adapted JSON Schema definition
     */
    protected function jsonSchema( array $schema ) : array
    {
        return \Aimeos\Prisma\Schema\Schema::map( $schema, function( array $node ) {
            $type = $node['type'] ?? null;

            if( $type === 'object' || ( is_array( $type ) && in_array( 'object', $type, true ) ) ) {
                $node['additionalProperties'] = false;
            }

            if( isset( $node['properties'] ) && is_array( $node['properties'] ) && empty( $node['required'] ) ) {
                $node['required'] = array_keys( $node['properties'] );
            }

            return $node;
        } );
    }


    /**
     * Parses tool calls from Cohere API response.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, array{id: string|null, name: string, arguments: array<string, mixed>}> Parsed tool calls
     */
    protected function toolCalls( array $result ) : array
    {
        $toolCalls = [];

        /** @var array<string, mixed> $msg */
        $msg = $result['message'] ?? [];
        /** @var array<int, array<string, mixed>> $calls */
        $calls = $msg['tool_calls'] ?? [];

        foreach( $calls as $call )
        {
            /** @var string|null $id */
            $id = $call['id'] ?? null;
            /** @var array{name?: string, arguments?: string} $fn */
            $fn = $call['function'] ?? [];

            $toolCalls[] = [
                'id' => $id,
                'name' => $fn['name'] ?? '',
                'arguments' => $this->jsonArgs( $fn['arguments'] ?? '{}' ),
            ];
        }

        return $toolCalls;
    }


    /**
     * Populates a TextResponse from a Cohere API result.
     *
     * @param TextResponse $res Response to populate
     * @param array<string, mixed> $result API response data
     */
    private function apply( TextResponse $res, array $result ) : void
    {
        $meta = $result;
        unset( $meta['message'], $meta['usage'] );

        /** @var array<string, mixed> $usage */
        $usage = $result['usage']['tokens'] ?? [];

        $res->withReason( match( $result['finish_reason'] ?? null ) {
                'COMPLETE' => TextResponse::STOP,
                'MAX_TOKENS' => TextResponse::LENGTH,
                'TOOL_CALL' => TextResponse::TOOL,
                'ERROR', 'ERROR_TOXIC', 'ERROR_LIMIT' => TextResponse::ERROR,
                default => TextResponse::UNKNOWN,
            } )
            ->withUsage(
                $this->tokens( $usage, ['input_tokens', 'output_tokens'] ),
                $usage,
            )
            ->withMeta( $meta );
    }


    /**
     * Builds the request payload for one Cohere Chat turn.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $stream Whether to enable SSE streaming
     * @return array<string, mixed> Request payload
     */
    private function chatParams( array $messages, array $options, int $step, bool $stream ) : array
    {
        $params = [
            'model' => $this->modelName( 'command-a-plus-05-2026' ),
            'messages' => $messages,
        ] + ( $stream ? ['stream' => true] : [] ) + $options
        + ( $this->maxTokens() ? ['max_tokens' => $this->maxTokens()] : [] );

        if( $tools = $this->toolsParam() )
        {
            $params['tools'] = $tools;

            // Cohere only accepts "REQUIRED"/"NONE"; auto is the default and must be omitted.
            // The configured choice applies only on the first step so the model can
            // produce a final text answer after calling the tools.
            $choice = $step === 1 ? match( $this->toolChoice() ) {
                self::REQUIRED => 'REQUIRED',
                self::NONE => 'NONE',
                default => null,
            } : null;

            if( $choice ) {
                $params['tool_choice'] = $choice;
            }
        }

        return $params;
    }


    /**
     * Runs the tool loop for the Cohere Chat API, drained eagerly into a TextResponse.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     */
    private function generate( array $messages, array $options ) : TextResponse
    {
        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options ) )->resolve();
    }


    /**
     * Streams one Cohere Chat turn, yielding each text delta and returning the reassembled result.
     *
     * The content (text and thinking), the tool plan and the tool calls with their accumulated
     * JSON arguments are reassembled into a result shaped like a regular Chat response.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open SSE body of this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function read( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        /** @var array<int, array<string, mixed>> $content */
        $content = [];
        /** @var array<int, array<string, mixed>> $calls */
        $calls = [];
        /** @var array<string, mixed> $result */
        $result = [];
        $plan = '';

        foreach( $this->streamData( $body ) as $event )
        {
            /** @var array<string, mixed> $delta */
            $delta = $event['delta']['message'] ?? [];
            $type = $event['type'] ?? '';

            // validate the server-supplied indexes against inflating the content and call maps
            $idx = str_starts_with( $type, 'tool-call-' )
                ? $this->streamSlot( $event['index'] ?? 0, count( $calls ), count( $calls ) )
                : $this->streamSlot( $event['index'] ?? 0, count( $content ), 0 );

            switch( $type )
            {
                case 'message-start':
                    $result['id'] = $event['id'] ?? null;
                    break;

                case 'content-start':
                    $content[$idx] = is_array( $delta['content'] ?? null ) ? $delta['content'] : [];
                    break;

                case 'content-delta':
                    foreach( array_intersect_key( (array) ( $delta['content'] ?? [] ), ['text' => 1, 'thinking' => 1] ) as $key => $value )
                    {
                        $content[$idx][$key] ??= '';
                        $content[$idx][$key] .= $value;

                        if( $key === 'text' && $value !== '' ) {
                            yield $value;
                        }
                    }
                    break;

                case 'tool-plan-delta':
                    $plan .= is_string( $delta['tool_plan'] ?? null ) ? $delta['tool_plan'] : '';
                    break;

                case 'tool-call-start':
                    $calls[$idx] = is_array( $delta['tool_calls'] ?? null ) ? $delta['tool_calls'] : [];
                    break;

                case 'tool-call-delta':
                    $args = $delta['tool_calls']['function']['arguments'] ?? '';
                    $calls[$idx]['function']['arguments'] ??= '';
                    $calls[$idx]['function']['arguments'] .= $args;
                    break;

                case 'message-end': // finish_reason and usage
                    $result = (array) ( $event['delta'] ?? [] ) + $result;
                    break;
            }
        }

        ksort( $content );
        ksort( $calls );

        // no-arg tools stream no argument deltas but Cohere requires a JSON object string on replay
        foreach( $calls as $idx => $call ) {
            $calls[$idx]['function']['arguments'] = ( $call['function']['arguments'] ?? '' ) ?: '{}';
        }

        $result['message'] = array_filter( [
            'role' => 'assistant',
            'tool_plan' => $plan,
            'tool_calls' => array_values( $calls ),
            'content' => array_values( $content ),
        ] );

        return $result;
    }


    /**
     * Runs the tool loop for the Cohere Chat API, streaming if requested.
     *
     * @param TextResponse $res Response to populate when the loop ends
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @param bool $stream Whether to stream the turns
     * @return \Generator<int, mixed> Text deltas and tool steps
     */
    private function run( TextResponse $res, array $messages, array $options, bool $stream = false ) : \Generator
    {
        $read = $stream ? $this->read( ... ) : null;

        $turn = function( int $step, array $messages, ?RateLimit &$rateLimit ) use ( $options, $stream, $read ) {
            return $this->turn( 'v2/chat', $this->chatParams( $messages, $options, $step, $stream ), $read, $rateLimit );
        };

        $this->apply( $res, yield from $this->toolLoop( $res, $messages, $turn,
            fn( array $result ) => [$this->texts( $result['message']['content'] ?? [] ), $this->toolCalls( $result )],
            fn( array $messages, array $result, array $steps ) => array_merge( $messages, [
                ( $result['message'] ?? [] ) ?: ['role' => 'assistant', 'content' => null]
            ], $this->toolResults( $steps ) )
        ) );
    }
}
