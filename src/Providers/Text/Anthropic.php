<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Anthropic as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Values\Mode;
use Aimeos\Prisma\Values\RateLimit;


class Anthropic extends Base implements Stream, Structure, Write
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $first = !empty( $options['prompt_first'] );
        $options = $this->allowed( $options, ['citations', 'temperature', 'top_p', 'top_k', 'thinking', 'effort'] );
        $messages = array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $prompt, $files, $first )]] );

        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options, true ) );
    }



    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $mode = $options['mode'] ?? null;
        $first = !empty( $options['prompt_first'] );
        $options = $this->allowed( $options, ['temperature', 'top_p', 'top_k', 'thinking', 'effort'] );

        if( Mode::from( $mode )->isJson() )
        {
            // JSON mode: embed the schema in the prompt and parse the JSON from the response text.
            $messages = array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $schema->toPrompt( $prompt ), $files, $first )]] );
        }
        else
        {
            $options['output_config'] = ['format' => ['type' => 'json_schema', 'schema' => $this->jsonSchema( $schema->toArray() )]];
            $messages = array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $prompt, $files, $first )]] );
        }

        $response = $this->generate( $messages, $options );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $first = !empty( $options['prompt_first'] );
        $options = $this->allowed( $options, ['citations', 'temperature', 'top_p', 'top_k', 'thinking', 'effort'] );

        return $this->generate(
            array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $prompt, $files, $first )]] ),
            $options
        );
    }


    /**
     * Returns the JSON Schema with "additionalProperties" disabled on every object.
     *
     * Anthropic's structured outputs require "additionalProperties": false on each
     * object and reject any other value.
     *
     * @param array<string, mixed> $schema JSON Schema definition
     * @return array<string, mixed> JSON Schema definition with closed objects
     */
    protected function jsonSchema( array $schema ) : array
    {
        return \Aimeos\Prisma\Schema\Schema::map( $schema, function( array $node ) {
            $type = $node['type'] ?? null;

            // Anthropic rejects a nullable enum as a "type" array plus "enum"; rewrite it to
            // the supported anyOf form with a dedicated null branch
            if( isset( $node['enum'] ) && is_array( $type ) && in_array( 'null', $type, true ) )
            {
                $enum = array_values( array_filter( $node['enum'], fn( $v ) => $v !== null ) );
                $head = array_filter( ['description' => $node['description'] ?? null] );

                return $head + ['anyOf' => [['enum' => $enum], ['type' => 'null']]];
            }

            // Anthropic's strict schema rejects numeric, length and item-count constraints
            // and supports only minItems 0 or 1; drop the rest and clamp minItems below
            unset(
                $node['minimum'], $node['maximum'], $node['exclusiveMinimum'],
                $node['exclusiveMaximum'], $node['multipleOf'],
                $node['minLength'], $node['maxLength'], $node['maxItems']
            );

            if( isset( $node['minItems'] ) && !in_array( $node['minItems'], [0, 1], true ) ) {
                $node['minItems'] = 1;
            }

            if( $type === 'object' || ( is_array( $type ) && in_array( 'object', $type, true ) ) ) {
                $node['additionalProperties'] = false;
            }

            return $node;
        } );
    }


    /**
     * Populates a TextResponse from an Anthropic API result.
     *
     * Shared by the non-streaming and streaming paths so both assemble the same final response.
     *
     * @param TextResponse $res Response to populate
     * @param array<string, mixed> $result API response data
     */
    private function apply( TextResponse $res, array $result ) : void
    {
        $thinking = null;
        $citations = [];

        /** @var array<int, array<string, mixed>> $contentBlocks */
        $contentBlocks = $result['content'] ?? [];

        foreach( $contentBlocks as $block )
        {
            if( ( $block['type'] ?? null ) === 'thinking' && isset( $block['thinking'] ) ) {
                $thinking = $block['thinking'];
            }

            foreach( $block['citations'] ?? [] as $cit )
            {
                $citations[] = new \Aimeos\Prisma\Values\Citation(
                    title: $cit['document_title'] ?? null,
                    source: $cit['cited_text'] ?? null,
                );
            }
        }

        $meta = $result;
        unset( $meta['content'], $meta['usage'] );

        if( $thinking ) {
            $meta['thinking'] = $thinking;
        }

        /** @var array<string, mixed> $usage */
        $usage = $result['usage'] ?? [];

        $res->withCitations( $citations )
            ->withReason( match( $result['stop_reason'] ?? null ) {
                'end_turn', 'stop_sequence' => TextResponse::STOP,
                'tool_use', 'pause_turn' => TextResponse::TOOL,
                'max_tokens' => TextResponse::LENGTH,
                'refusal' => TextResponse::CONTENT,
                default => TextResponse::UNKNOWN,
            } )
            ->withUsage(
                $this->tokens( $usage, ['input_tokens', 'output_tokens'] ),
                $usage,
            )
            ->withMeta( $meta );
    }


    /**
     * Forces an empty tool_use "input" ([]) back to an object ({}) so the resent message is accepted.
     *
     * @param array<int, array<string, mixed>> $content Assistant content blocks
     * @return array<int, array<string, mixed>> Normalized content blocks
     */
    private function assistantContent( array $content ) : array
    {
        foreach( $content as &$block )
        {
            if( ( $block['type'] ?? '' ) === 'tool_use' && empty( $block['input'] ) ) {
                $block['input'] = (object) [];
            }
        }

        return $content;
    }


    /**
     * Runs the Anthropic Messages tool loop, drained eagerly into a TextResponse.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     */
    private function generate( array $messages, array $options ) : TextResponse
    {
        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options ) )->resolve();
    }


    /**
     * Builds the request payload for one Anthropic Messages turn.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Provider specific options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $stream Whether to enable SSE streaming
     * @return array<string, mixed> Request payload
     */
    private function messageParams( array $messages, array $options, int $step, bool $stream ) : array
    {
        $params = [
            'model' => $this->modelName( 'claude-opus-5-5' ),
            'messages' => $messages,
            'max_tokens' => $this->maxTokens() ?? 4096,
        ] + ( $stream ? ['stream' => true] : [] ) + $options;

        // the Messages API takes the effort level inside "output_config", beside a structured output format
        if( isset( $params['effort'] ) ) {
            $params['output_config'] = ['effort' => $params['effort']] + ( $params['output_config'] ?? [] );
            unset( $params['effort'] );
        }

        // an explicit "thinking" option wins; otherwise withThinkingBudget() enables a fixed budget
        if( !isset( $params['thinking'] ) && $this->reasoningEnabled() !== false && ( $thinkingBudget = $this->thinkingBudget() ) ) {
            $params['thinking'] = ['type' => 'enabled', 'budget_tokens' => $thinkingBudget];
        }

        if( $system = $this->systemPrompt() ) {
            $params['system'] = $system;
        }

        if( $tools = $this->toolsParam() )
        {
            $params['tools'] = $tools;

            // apply the configured tool choice only on the first step, so the model can answer after
            $toolChoice = $step === 1 ? match( $this->toolChoice() ) {
                self::REQUIRED => ['type' => 'any'],
                self::AUTO => ['type' => 'auto'],
                default => null,
            } : ['type' => 'auto'];

            if( $toolChoice ) {
                $params['tool_choice'] = $toolChoice;
            }
        }

        return $params;
    }


    /**
     * Streams an Anthropic Messages request, yielding each text delta and returning the result.
     *
     * Reassembles the content blocks (text, thinking and tool_use with their accumulated JSON
     * input) into a result shaped like a regular Messages response, returned via the generator value.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open SSE body for this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function read( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        /** @var array<string, mixed> $message */
        $message = [];
        /** @var array<int, array<string, mixed>> $blocks */
        $blocks = [];
        /** @var array<int, string> $buffers */
        $buffers = [];

        foreach( $this->streamData( $body ) as $event )
        {
            // validate the server-supplied block index against inflating the block map
            $idx = $this->streamSlot( $event['index'] ?? 0, count( $blocks ), 0 );

            switch( $event['type'] ?? '' )
            {
                case 'message_start':
                    // seed the result with the message envelope (id, model, role, ...) for meta()
                    /** @var array<string, mixed> $message */
                    $message = $event['message'] ?? [];
                    break;

                case 'content_block_start':
                    $blocks[$idx] = $event['content_block'] ?? [];
                    $buffers[$idx] = '';
                    break;

                case 'content_block_delta':
                    /** @var array<string, mixed> $delta */
                    $delta = $event['delta'] ?? [];

                    switch( $delta['type'] ?? '' )
                    {
                        case 'text_delta':
                            $text = $delta['text'] ?? '';
                            $blocks[$idx]['text'] ??= '';
                            $blocks[$idx]['text'] .= $text;

                            if( $text !== '' ) {
                                yield $text;
                            }
                            break;

                        case 'input_json_delta':
                            $buffers[$idx] ??= '';
                            $buffers[$idx] .= ( $delta['partial_json'] ?? '' );
                            break;

                        case 'thinking_delta':
                            $blocks[$idx]['thinking'] ??= '';
                            $blocks[$idx]['thinking'] .= ( $delta['thinking'] ?? '' );
                            break;

                        case 'signature_delta':
                            $blocks[$idx]['signature'] ??= '';
                            $blocks[$idx]['signature'] .= ( $delta['signature'] ?? '' );
                            break;

                        case 'citations_delta':
                            if( isset( $delta['citation'] ) ) {
                                $blocks[$idx]['citations'][] = $delta['citation'];
                            }
                            break;
                    }
                    break;

                case 'content_block_stop':
                    if( ( $blocks[$idx]['type'] ?? '' ) === 'tool_use' ) {
                        $blocks[$idx]['input'] = $this->jsonArgs( $buffers[$idx] ?? '' );
                    }
                    break;

                case 'message_delta':
                    $message['stop_reason'] = $event['delta']['stop_reason'] ?? $message['stop_reason'] ?? null;
                    $message['usage'] = (array) ( $event['usage'] ?? [] ) + (array) ( $message['usage'] ?? [] );
                    break;
            }
        }

        ksort( $blocks );

        $message['content'] = array_values( $blocks );

        return $message;
    }


    /**
     * Runs the Anthropic Messages tool loop, streaming if requested.
     *
     * Single loop shared by write() (drained via generate()) and stream() (iterated lazily).
     * A turn ending with stop_reason "pause_turn" is resumed within the same turn.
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

        $turn = function( int &$step, array &$messages, ?RateLimit &$rateLimit ) use ( $options, $stream, $read ) {
            $result = yield from $this->turn( 'v1/messages', $this->messageParams( $messages, $options, $step, $stream ), $read, $rateLimit );

            // "pause_turn" means a long-running server-side tool needs another request; resend
            // the accumulated assistant content to resume instead of ending with a partial answer
            while( ( $result['stop_reason'] ?? null ) === 'pause_turn' && $step < $this->maxSteps() )
            {
                $messages[] = ['role' => 'assistant', 'content' => $this->assistantContent( $result['content'] ?? [] )];
                $params = $this->messageParams( $messages, $options, ++$step, $stream );
                $result = yield from $this->turn( 'v1/messages', $params, $read, $rateLimit );
            }

            return $result;
        };

        $this->apply( $res, yield from $this->toolLoop( $res, $messages, $turn,
            fn( array $result ) => [$this->texts( $result['content'] ?? [] ), $this->toolCalls( $result )],
            fn( array $messages, array $result, array $steps ) => array_merge( $messages, [
                ['role' => 'assistant', 'content' => $this->assistantContent( $result['content'] ?? [] )]
            ], $this->toolResults( $steps ) )
        ) );
    }
}
