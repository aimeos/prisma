<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Gemini as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Values\Mode;
use Aimeos\Prisma\Values\RateLimit;


class Gemini extends Base implements Stream, Structure, Vectorize, Write
{
    // Default chat model
    protected const MODEL = 'gemini-flash-latest';


    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'topP', 'topK', 'serviceTier', 'thinkingConfig'] );
        $contents = array_merge( $this->mapMessages(), [['role' => 'user', 'parts' => $this->content( $prompt, $files )]] );

        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $contents, $options, true ) );
    }


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $mode = Mode::from( $options['mode'] ?? null );
        $options = $this->allowed( $options, ['temperature', 'topP', 'topK', 'serviceTier', 'thinkingConfig'] );
        $format = ['mimeType' => 'APPLICATION_JSON'];

        if( $mode->isJson() ) {
            // JSON mode keeps the schema in the prompt while responseFormat constrains the MIME type.
            $prompt = $schema->toPrompt( $prompt );
        } else {
            $format['schema'] = $schema->toArray();
        }

        $options['responseFormat'] = ['text' => $format];

        $response = $this->generate(
            array_merge( $this->mapMessages(), [['role' => 'user', 'parts' => $this->content( $prompt, $files )]] ),
            $options
        );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $model = $this->modelName( 'gemini-embedding-2' );
        $allowed = $this->allowed( $options, ['taskType', 'title'] );

        $requests = array_map( fn( string $text ) => [
            'model' => 'models/' . $model,
            'content' => ['parts' => [['text' => $text]]],
        ] + ( $size ? ['outputDimensionality' => $size] : [] ) + $allowed, array_values( $texts ) );

        $data = $this->post( $this->modelPath( $model ) . ':batchEmbedContents', ['requests' => $requests] );

        /** @var array<int, array<string, mixed>> $embeddings */
        $embeddings = $data['embeddings'] ?? [];
        /** @var array<int, array<int, float>|null> $vectors */
        $vectors = array_map( fn( $item ) => $item['values'] ?? null, $embeddings );

        return VectorResponse::fromVectors( $vectors );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'topP', 'topK', 'serviceTier', 'thinkingConfig'] );

        return $this->generate(
            array_merge( $this->mapMessages(), [['role' => 'user', 'parts' => $this->content( $prompt, $files )]] ),
            $options
        );
    }


    /**
     * Returns the path of the model resource.
     *
     * @param string|null $model Model name
     * @return string Model resource path
     */
    protected function modelPath( ?string $model ) : string
    {
        return 'v1beta/models/' . $model;
    }


    /**
     * Populates a TextResponse from a Gemini API result.
     *
     * Shared by the non-streaming and streaming paths so both assemble the same final response.
     * Must run after toolLoop() added the texts, which the citation offsets refer to.
     *
     * @param TextResponse $res Response to populate
     * @param array<string, mixed> $data API response data
     */
    private function apply( TextResponse $res, array $data ) : void
    {
        /** @var array<int, array<string, mixed>> $candidates */
        $candidates = $data['candidates'] ?? [];
        $first = current( $candidates ) ?: [];

        /** @var array<string, mixed> $meta */
        $meta = is_array( $first['metadata'] ?? null ) ? $first['metadata'] : [];

        $thinking = null;

        /** @var array<int, array<string, mixed>> $parts */
        $parts = $first['content']['parts'] ?? [];

        foreach( $parts as $part )
        {
            if( $part['thought'] ?? false ) {
                $thinking = $part['text'] ?? null;
            }
        }

        if( $thinking ) {
            $meta['thinking'] = $thinking;
        }

        $citations = $this->parseCitations( $first, array_values( $res->texts() ) );

        /** @var array<string, mixed> $usage */
        $usage = $data['usageMetadata'] ?? [];

        $res->withCitations( $citations )
            ->withReason( match( $first['finishReason'] ?? null ) {
                'STOP' => TextResponse::STOP,
                'MAX_TOKENS' => TextResponse::LENGTH,
                'SAFETY', 'RECITATION' => TextResponse::CONTENT,
                default => TextResponse::UNKNOWN,
            } )
            ->withUsage(
                $this->tokens( $usage, ['totalTokenCount'] ),
                $usage,
            )
            ->withMeta( $meta );
    }


    /**
     * Forces an empty functionCall "args" ([]) back to an object ({}) so the resent content is accepted.
     *
     * @param array<string, mixed> $content Model content with parts
     * @return array<string, mixed> Normalized content
     */
    private function assistantContent( array $content ) : array
    {
        if( !isset( $content['parts'] ) || !is_array( $content['parts'] ) ) {
            return $content;
        }

        foreach( $content['parts'] as &$part )
        {
            if( isset( $part['functionCall'] ) && empty( $part['functionCall']['args'] ) ) {
                $part['functionCall']['args'] = (object) [];
            }
        }

        return $content;
    }


    /**
     * Runs the Gemini tool loop, drained eagerly into a TextResponse.
     *
     * @param array<int, array<string, mixed>> $contents Chat contents
     * @param array<string, mixed> $options Pre-filtered request options
     */
    private function generate( array $contents, array $options ) : TextResponse
    {
        return TextResponse::fromStream( fn( TextResponse $res ) => $this->run( $res, $contents, $options ) )->resolve();
    }


    /**
     * Builds the request payload for the Gemini generateContent API.
     *
     * @param array<int, array<string, mixed>> $contents Chat contents
     * @param array<string, mixed> $options Request options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $force Force a function call (mode ANY) for the MALFORMED_FUNCTION_CALL retry
     * @return array<string, mixed> Request payload
     */
    private function generateRequest( array $contents, array $options, int $step, bool $force = false ) : array
    {
        // service_tier (Flex Inference) is a top-level request field, not a generationConfig entry
        $serviceTier = $options['serviceTier'] ?? null;
        unset( $options['serviceTier'] );

        $genConfig = [
            'responseModalities' => ['TEXT']
        ] + $options;

        if( $this->maxTokens() ) {
            $genConfig['maxOutputTokens'] = $this->maxTokens();
        }

        // Explicit provider options win. Otherwise a budget controls thinking and the
        // provider-agnostic reasoning switch can disable it with a zero budget.
        if( !isset( $genConfig['thinkingConfig'] ) && $this->thinkingBudget() !== null ) {
            $genConfig['thinkingConfig'] = ['thinkingBudget' => $this->thinkingBudget()];
        } elseif( !isset( $genConfig['thinkingConfig'] ) && $this->reasoningEnabled() === false ) {
            $genConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $request = [
            'contents' => $contents,
            'generationConfig' => $genConfig,
        ];

        if( $system = $this->systemPrompt() ) {
            $request['systemInstruction'] = ['parts' => [['text' => $system]]];
        }

        if( $serviceTier !== null ) {
            $request['service_tier'] = $serviceTier;
        }

        if( $tools = $this->toolsParam() )
        {
            $request['tools'] = $tools;

            if( $toolConfig = $this->toolConfig( $step, $force ) ) {
                $request['toolConfig'] = $toolConfig;
            }
        }

        return $request;
    }


    /**
     * Parses grounding citations from a Gemini candidate response.
     *
     * @param array<string, mixed> $candidate Candidate response data
     * @param array<int, string|null> $texts Extracted text content
     * @return array<int, \Aimeos\Prisma\Values\Citation> Parsed citations
     */
    private function parseCitations( array $candidate, array $texts ) : array
    {
        /** @var array<int, \Aimeos\Prisma\Values\Citation> */
        $citations = [];
        $grounding = $candidate['groundingMetadata'] ?? [];

        /** @var array<int, array<string, mixed>> $chunks */
        $chunks = $grounding['groundingChunks'] ?? [];

        /** @var array<int, array<string, mixed>> $supports */
        $supports = $grounding['groundingSupports'] ?? [];
        $fullText = null;

        foreach( $supports as $support )
        {
            $fullText ??= implode( '', $texts );

            /** @var array<string, mixed> $segment */
            $segment = $support['segment'] ?? [];
            $start = $segment['startIndex'] ?? null;
            $end = $segment['endIndex'] ?? null;
            $cited = is_int( $start ) && is_int( $end ) ? mb_substr( $fullText, $start, $end - $start ) : null;

            /** @var array<int, int> $indices */
            $indices = $support['groundingChunkIndices'] ?? [];

            foreach( $indices as $idx )
            {
                $web = $chunks[$idx]['web'] ?? [];
                $citations[] = new \Aimeos\Prisma\Values\Citation(
                    title: $web['title'] ?? null,
                    url: $web['uri'] ?? null,
                    text: $cited ?: null,
                );
            }
        }

        return $citations;
    }


    /**
     * Streams a Gemini generateContent request, yielding deltas and returning the result.
     *
     * Accumulates the streamed parts (answer text, thinking and functionCall parts) into a
     * result shaped like a regular generateContent response, returned via the generator value.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open SSE body for this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function read( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        $text = '';
        $thinking = '';
        $finishReason = null;
        $signature = null;
        /** @var array<int, array<string, mixed>> $functionCalls */
        $functionCalls = [];
        /** @var array<string, mixed> $grounding */
        $grounding = [];
        /** @var array<string, mixed> $usage */
        $usage = [];

        foreach( $this->streamData( $body ) as $event )
        {
            /** @var array<int, array<string, mixed>> $candidates */
            $candidates = $event['candidates'] ?? [];
            /** @var array<string, mixed> $candidate */
            $candidate = current( $candidates ) ?: [];

            /** @var array<int, array<string, mixed>> $parts */
            $parts = $candidate['content']['parts'] ?? [];

            foreach( $parts as $part )
            {
                if( isset( $part['functionCall'] ) ) {
                    $functionCalls[] = $part;
                } elseif( $part['thought'] ?? false ) {
                    $thinking .= $part['text'] ?? '';
                } elseif( ( $chunk = $part['text'] ?? '' ) !== '' ) {
                    $text .= $chunk;
                    yield $chunk;
                }

                // Gemini 3 emits a thoughtSignature once per turn; capture the first to backfill below
                if( !empty( $part['thoughtSignature'] ) ) {
                    $signature ??= $part['thoughtSignature'];
                }
            }

            $finishReason = $candidate['finishReason'] ?? $finishReason;

            // grounding metadata and usage arrive complete in a later chunk, so the latest wins
            if( !empty( $candidate['groundingMetadata'] ) && is_array( $candidate['groundingMetadata'] ) ) {
                $grounding = $candidate['groundingMetadata'];
            }

            if( !empty( $event['usageMetadata'] ) && is_array( $event['usageMetadata'] ) ) {
                $usage = $event['usageMetadata'];
            }
        }

        // Gemini 3 rejects the follow-up turn unless each replayed functionCall carries a
        // thoughtSignature; backfill the captured one onto the calls missing it
        if( $signature !== null )
        {
            foreach( $functionCalls as &$call )
            {
                if( empty( $call['thoughtSignature'] ) ) {
                    $call['thoughtSignature'] = $signature;
                }
            }

            unset( $call );
        }

        // rebuild the parts in the non-streaming order (thinking, answer, tool calls)
        $parts = array_merge(
            $thinking !== '' ? [['text' => $thinking, 'thought' => true]] : [],
            $text !== '' ? [['text' => $text]] : [],
            $functionCalls
        );

        return [
            'candidates' => [array_filter( [
                'content' => ['role' => 'model', 'parts' => $parts],
                'finishReason' => $finishReason,
                'groundingMetadata' => $grounding,
            ] )],
            'usageMetadata' => $usage,
        ];
    }


    /**
     * Runs the Gemini tool loop, streaming if requested.
     *
     * Single loop shared by write() (drained via generate()) and stream() (iterated lazily).
     * A MALFORMED_FUNCTION_CALL turn is retried once within the same turn.
     *
     * @param TextResponse $res Response to populate when the loop ends
     * @param array<int, array<string, mixed>> $contents Chat contents
     * @param array<string, mixed> $options Pre-filtered request options
     * @param bool $stream Whether to stream the turns
     * @return \Generator<int, mixed> Text deltas and tool steps
     */
    private function run( TextResponse $res, array $contents, array $options, bool $stream = false ) : \Generator
    {
        $endpoint = $this->modelPath( $this->modelName( static::MODEL ) ) . ( $stream ? ':streamGenerateContent?alt=sse' : ':generateContent' );
        $read = $stream ? $this->read( ... ) : null;

        $turn = function( int $step, array $contents, ?RateLimit &$rateLimit ) use ( $endpoint, $options, $read ) {
            $params = $this->generateRequest( $contents, $options, $step );
            $data = yield from $this->turn( $endpoint, $params, $read, $rateLimit );

            // Gemini 2.5 can return MALFORMED_FUNCTION_CALL with empty parts; retry once
            // with $force so generateRequest() requests a function call (mode ANY) and gets one
            if( $this->tools() && !$this->toolCalls( $data ) && ( $data['candidates'][0]['finishReason'] ?? null ) === 'MALFORMED_FUNCTION_CALL' )
            {
                $params = $this->generateRequest( $contents, $options, $step, true );
                $data = yield from $this->turn( $endpoint, $params, $read, $rateLimit );
            }

            return $data;
        };

        $this->apply( $res, yield from $this->toolLoop( $res, $contents, $turn,
            fn( array $data ) => [$this->candidateTexts( $data['candidates'] ?? [] ), $this->toolCalls( $data )],
            fn( array $contents, array $data, array $steps ) => array_merge( $contents,
                isset( $data['candidates'][0] ) ? [$this->assistantContent( $data['candidates'][0]['content'] ?? [] )] : [],
                $this->toolResults( $steps )
            )
        ) );
    }


    /**
     * Returns the tool configuration for the given step.
     *
     * @param int $step Current step of the tool loop, starting at 1
     * @param bool $force Force a function call (mode ANY) for the MALFORMED_FUNCTION_CALL retry
     * @return array<string, mixed> Tool configuration or empty if none is required
     */
    private function toolConfig( int $step, bool $force ) : array
    {
        if( $force ) {
            return ['functionCallingConfig' => ['mode' => 'ANY']];
        }

        // apply the configured tool choice only on the first step, so the model can answer after
        $mode = $step === 1 ? match( $this->toolChoice() ) {
            self::AUTO => 'AUTO',
            self::REQUIRED => 'ANY',
            self::NONE => 'NONE',
            default => null,
        } : 'AUTO';

        $config = $mode ? ['functionCallingConfig' => ['mode' => $mode]] : [];

        // run server-side provider tools in the same turn as custom function tools
        if( $this->tools() && $this->providerTools() ) {
            $config['includeServerSideToolInvocations'] = true;
        }

        return $config;
    }
}
