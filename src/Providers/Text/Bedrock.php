<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Bedrock as BedrockBase;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Values\RateLimit;


class Bedrock extends BedrockBase implements Stream, Structure, Vectorize, Write
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'topP'] );
        $messages = array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $prompt, $files )]] );

        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options, true ) );
    }


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'topP'] );

        $response = $this->generate(
            array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $schema->toPrompt( $prompt ), $files )]] ),
            $options
        );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $vectors = [];
        $model = (string) $this->modelName( 'amazon.nova-2-multimodal-embeddings-v1:0' );
        $nova = str_contains( $model, 'nova-2-multimodal-embeddings' );

        if( $nova )
        {
            $allowed = $this->sanitize( $this->allowed( $options, ['embeddingPurpose', 'truncationMode'] ), [
                'embeddingPurpose' => ['GENERIC_INDEX', 'GENERIC_RETRIEVAL', 'TEXT_RETRIEVAL', 'IMAGE_RETRIEVAL',
                    'VIDEO_RETRIEVAL', 'DOCUMENT_RETRIEVAL', 'AUDIO_RETRIEVAL', 'CLASSIFICATION', 'CLUSTERING'],
                'truncationMode' => ['START', 'END', 'NONE'],
            ] );
        }
        else {
            $allowed = $this->allowed( $options, ['normalize', 'embeddingTypes'] );
        }

        $used = 0;

        // Bedrock has no batch embedding API, so bound the requests in flight against its rate limits
        foreach( array_chunk( array_values( $texts ), 16, true ) as $chunk )
        {
            $promises = [];

            foreach( $chunk as $index => $text )
            {
                $promises[$index] = $this->client()->postAsync( $this->baseUrl . '/model/' . $model . '/invoke', [
                    'json' => $this->embedRequest( $text, $size, $allowed, $nova ),
                ] );
            }

            foreach( $promises as $index => $promise )
            {
                $data = $this->received( $promise->wait() );

                /** @var array<int, array{embedding?: array<int, float>}> $embeddings */
                $embeddings = $data['embeddings'] ?? [];
                /** @var array<int, float>|null $embedding */
                $embedding = $nova ? ( $embeddings[0]['embedding'] ?? null ) : ( $data['embedding'] ?? null );
                $vectors[$index] = $embedding;
                $used += $this->tokens( $data, ['inputTextTokenCount'] ) ?? 0;
            }
        }

        /** @var array<int, array<int, float>|null> $vectors */
        return VectorResponse::fromVectors( $vectors )->withUsage( $used );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'topP'] );

        return $this->generate(
            array_merge( $this->mapMessages(), [['role' => 'user', 'content' => $this->content( $prompt, $files )]] ),
            $options
        );
    }


    /**
     * Parses tool calls from Bedrock/Converse API response.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, array{id: string|null, name: string, arguments: array<string, mixed>}> Parsed tool calls
     */
    protected function toolCalls( array $result ) : array
    {
        $toolCalls = [];

        /** @var array<string, mixed> $output */
        $output = $result['output'] ?? [];
        /** @var array<string, mixed> $outputMsg */
        $outputMsg = $output['message'] ?? [];
        /** @var array<int, array<string, mixed>> $contentBlocks */
        $contentBlocks = $outputMsg['content'] ?? [];

        foreach( $contentBlocks as $block )
        {
            if( isset( $block['toolUse'] ) ) {
                /** @var array<string, mixed> $toolUse */
                $toolUse = $block['toolUse'];
                /** @var string|null $id */
                $id = $toolUse['toolUseId'] ?? null;
                /** @var string $name */
                $name = $toolUse['name'] ?? '';
                // Normalize a scalar/null "input" to an empty argument map.
                $input = is_array( $toolUse['input'] ?? null ) ? $toolUse['input'] : [];

                $toolCalls[] = [
                    'id' => $id,
                    'name' => $name,
                    'arguments' => $input,
                ];
            }
        }

        return $toolCalls;
    }


    /**
     * Builds tool result messages in Bedrock/Converse format.
     *
     * @param array<int, \Aimeos\Prisma\Tools\Step> $results Tool execution results
     * @return array<int, array<string, mixed>> Formatted tool result messages
     */
    protected function toolResults( array $results ) : array
    {
        $content = [];

        foreach( $results as $step )
        {
            $content[] = [
                'toolResult' => [
                    'toolUseId' => $step->id(),
                    'content' => [['text' => $step->result()]],
                ],
            ];
        }

        return [['role' => 'user', 'content' => $content]];
    }


    /**
     * Builds the tools parameter in Bedrock/Converse format.
     *
     * @return array<int, array<string, mixed>> Formatted tools definition
     */
    protected function toolsParam() : array
    {
        $tools = [];

        foreach( $this->tools() as $tool )
        {
            $tools[] = [
                'toolSpec' => [
                    'name' => $tool->name(),
                    'description' => $tool->description(),
                    'inputSchema' => [
                        'json' => $tool->schema()->toArray(),
                    ],
                ],
            ];
        }

        return $tools;
    }


    /**
     * Populates a TextResponse from a Bedrock Converse API result.
     *
     * @param TextResponse $res Response to populate
     * @param array<string, mixed> $result API response data
     */
    private function apply( TextResponse $res, array $result ) : void
    {
        /** @var array<int, array<string, mixed>> $contentBlocks */
        $contentBlocks = $result['output']['message']['content'] ?? [];
        $thinking = null;

        foreach( $contentBlocks as $block )
        {
            if( isset( $block['reasoningContent']['reasoningText']['text'] ) ) {
                $thinking = $block['reasoningContent']['reasoningText']['text'];
            }
        }

        $meta = $result;
        unset( $meta['output'], $meta['usage'] );

        if( $thinking ) {
            $meta['thinking'] = $thinking;
        }

        /** @var array<string, mixed> $usage */
        $usage = $result['usage'] ?? [];

        $res->withReason( match( $result['stopReason'] ?? null ) {
                'end_turn', 'stop_sequence' => TextResponse::STOP,
                'tool_use' => TextResponse::TOOL,
                'max_tokens' => TextResponse::LENGTH,
                'content_filtered' => TextResponse::CONTENT,
                default => TextResponse::UNKNOWN,
            } )
            ->withUsage(
                $this->tokens( $usage, ['inputTokens', 'outputTokens'] ),
                $usage,
            )
            ->withMeta( $meta );
    }


    /**
     * Forces an empty toolUse "input" ([]) back to an object ({}) so the resent message is accepted.
     *
     * @param array<string, mixed> $message Assistant message with content blocks
     * @return array<string, mixed> Normalized message
     */
    private function assistantContent( array $message ) : array
    {
        if( !isset( $message['content'] ) || !is_array( $message['content'] ) ) {
            return $message;
        }

        foreach( $message['content'] as &$block )
        {
            if( isset( $block['toolUse'] ) && empty( $block['toolUse']['input'] ) ) {
                $block['toolUse']['input'] = (object) [];
            }
        }

        return $message;
    }


    /**
     * Builds content blocks with images and text in Bedrock/Converse format.
     *
     * @param string $prompt Text prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Image files
     * @return array<int, array<string, mixed>> Content blocks
     */
    private function content( string $prompt, array $files ) : array
    {
        $content = [];

        foreach( $files as $file )
        {
            // content first, so the mime type of URL files is detected from it without another request
            $bytes = $file->base64();

            $content[] = [
                'image' => [
                    'format' => explode( '/', (string) $file->mimeType() )[1] ?? 'png',
                    'source' => [
                        'bytes' => $bytes
                    ]
                ]
            ];
        }

        $content[] = ['text' => $prompt];

        return $content;
    }


    /**
     * Builds the request payload for one Converse turn.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Request options
     * @param int $step Current step in the tool loop (1-based)
     * @return array<string, mixed> Request payload
     */
    private function converseParams( array $messages, array $options, int $step ) : array
    {
        $request = [
            'messages' => $messages,
        ];

        if( $system = $this->systemPrompt() ) {
            $request['system'] = [['text' => $system]];
        }

        $config = $options;

        if( $this->maxTokens() ) {
            $config['maxTokens'] = $this->maxTokens();
        }

        if( !empty( $config ) ) {
            $request['inferenceConfig'] = $config;
        }

        if( $this->thinkingBudget() ) {
            $request['performanceConfig'] = ['reasoningBudgetTokens' => $this->thinkingBudget()];
        }

        if( $tools = $this->toolsParam() ) {
            $request['toolConfig'] = ['tools' => $tools];

            // Converse only supports forcing tool use via "any"; auto/none are left to
            // the default. Force it only on the first step so the model can produce a
            // final text answer after calling the tools.
            if( $step === 1 && $this->toolChoice() === self::REQUIRED ) {
                $request['toolConfig']['toolChoice'] = ['any' => (object) []];
            }
        }

        return $request;
    }


    /**
     * Returns the URL of a Converse operation for the configured model.
     *
     * @param string $operation "converse" or "converse-stream"
     * @return string Absolute operation URL
     */
    private function converseUrl( string $operation ) : string
    {
        return $this->baseUrl . '/model/' . $this->modelName( 'global.amazon.nova-2-lite-v1:0' ) . '/' . $operation;
    }


    /**
     * Returns the embedding request of a single text for the Nova or Titan models.
     *
     * @param string $text Text to embed
     * @param int|null $size Number of vector dimensions or NULL for the model default
     * @param array<string, mixed> $allowed Filtered model options
     * @param bool $nova Whether a Nova multimodal embedding model is used
     * @return array<string, mixed> Request body
     */
    private function embedRequest( string $text, ?int $size, array $allowed, bool $nova ) : array
    {
        if( !$nova ) {
            return ['inputText' => $text] + ( $size ? ['dimensions' => $size] : [] ) + $allowed;
        }

        return [
            'schemaVersion' => 'nova-multimodal-embed-v1',
            'taskType' => 'SINGLE_EMBEDDING',
            'singleEmbeddingParams' => [
                'embeddingPurpose' => $allowed['embeddingPurpose'] ?? 'GENERIC_INDEX',
                'embeddingDimension' => $size ?? 3072,
                'text' => [
                    'truncationMode' => $allowed['truncationMode'] ?? 'END',
                    'value' => $text,
                ],
            ],
        ];
    }


    /**
     * Runs the tool loop for the Bedrock Converse API, drained eagerly into a TextResponse.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Request options
     */
    private function generate( array $messages, array $options ) : TextResponse
    {
        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $messages, $options ) )->resolve();
    }


    /**
     * Maps the conversation history to Bedrock Converse messages.
     *
     * @return array<int, array<string, mixed>> History messages
     */
    private function mapMessages() : array
    {
        $messages = [];

        foreach( $this->history() as $msg )
        {
            $messages[] = $msg['role'] === 'assistant'
                ? ['role' => 'assistant', 'content' => [['text' => $msg['content']]]]
                : ['role' => 'user', 'content' => $this->content( $msg['content'], $msg['files'] )];
        }

        return $messages;
    }


    /**
     * Streams one Converse turn, yielding each text delta and returning the reassembled result.
     *
     * The content blocks (text, reasoning and tool use with its accumulated JSON input) are
     * reassembled into a result shaped like a regular Converse response.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open event stream body of this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function read( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        /** @var array<int, array<string, mixed>> $blocks */
        $blocks = [];
        /** @var array<int, string> $inputs */
        $inputs = [];
        /** @var array<string, mixed> $result */
        $result = [];
        /** @var array<int|string, int> $slots */
        $slots = [];

        foreach( $this->streamEvents( $body ) as $type => $event )
        {
            // only toolUse blocks are started explicitly, so map each server index to the next slot when
            // first seen; this keeps the block map dense and a later index can't hit another block's slot
            $key = $event['contentBlockIndex'] ?? 0;
            $idx = $slots[is_int( $key ) ? $key : 0] ??= count( $slots );
            /** @var array<string, mixed> $delta */
            $delta = $event['delta'] ?? [];

            switch( $type )
            {
                case 'contentBlockStart':
                    if( is_array( $tool = $event['start']['toolUse'] ?? null ) ) {
                        $blocks[$idx] = ['toolUse' => $tool];
                    }
                    break;

                case 'contentBlockDelta':
                    if( is_string( $text = $delta['text'] ?? null ) )
                    {
                        $blocks[$idx]['text'] ??= '';
                        $blocks[$idx]['text'] .= $text;

                        if( $text !== '' ) {
                            yield $text;
                        }
                    }
                    elseif( is_string( $input = $delta['toolUse']['input'] ?? null ) )
                    {
                        $inputs[$idx] ??= '';
                        $inputs[$idx] .= $input;
                    }
                    elseif( is_string( $redacted = $delta['reasoningContent']['redactedContent'] ?? null ) )
                    {
                        // encrypted reasoning must be replayed unchanged in the next turn
                        $blocks[$idx]['reasoningContent']['redactedContent'] ??= '';
                        $blocks[$idx]['reasoningContent']['redactedContent'] .= $redacted;
                    }
                    elseif( is_array( $reasoning = $delta['reasoningContent'] ?? null ) )
                    {
                        foreach( array_intersect_key( $reasoning, ['text' => 1, 'signature' => 1] ) as $key => $value )
                        {
                            $blocks[$idx]['reasoningContent']['reasoningText'][$key] ??= '';
                            $blocks[$idx]['reasoningContent']['reasoningText'][$key] .= $value;
                        }
                    }
                    break;

                case 'contentBlockStop':
                    if( isset( $blocks[$idx]['toolUse'] ) ) {
                        $blocks[$idx]['toolUse']['input'] = $this->jsonArgs( $inputs[$idx] ?? '' );
                    }
                    break;

                case 'messageStop': // stopReason
                case 'metadata': // usage and metrics
                    $result = $event + $result;
                    break;
            }
        }

        ksort( $blocks );
        $result['output'] = ['message' => ['role' => 'assistant', 'content' => array_values( $blocks )]];

        return $result;
    }


    /**
     * Runs the tool loop for the Bedrock Converse API, streaming if requested.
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
        $url = $this->converseUrl( $stream ? 'converse-stream' : 'converse' );

        $turn = function( int $step, array $messages, ?RateLimit &$rateLimit ) use ( $url, $options, $read ) {
            return $this->turn( $url, $this->converseParams( $messages, $options, $step ), $read, $rateLimit );
        };

        $this->apply( $res, yield from $this->toolLoop( $res, $messages, $turn,
            fn( array $result ) => [$this->texts( $result['output']['message']['content'] ?? [] ), $this->toolCalls( $result )],
            fn( array $messages, array $result, array $steps ) => array_merge( $messages, [
                $this->assistantContent( ( $result['output']['message'] ?? [] ) ?: ['role' => 'assistant', 'content' => []] )
            ], $this->toolResults( $steps ) )
        ) );
    }
}
