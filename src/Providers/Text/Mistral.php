<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Mistral as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Values\RateLimit;


class Mistral extends Base implements Stream, Structure, Vectorize, Write
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p', 'reasoning_effort'] );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        // provider tools require the Mistral Conversations API, which is used non-streaming
        if( $this->providerTools() ) {
            return TextResponse::fromStream( fn( TextResponse $res ) => $this->runConversation( $res, $messages, $options ) );
        }

        return $this->streamCompletions( 'v1/chat/completions', 'mistral-large-latest', $messages, $options );
    }



    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $mode = $options['mode'] ?? null;
        $options = $this->allowed( $options, ['temperature', 'top_p', 'reasoning_effort'] );

        // Mistral rejects "response_format" together with "tools" in a single request. With
        // custom tools registered, embed the schema in the prompt and run the normal tool
        // loop, then parse the JSON from the final text instead of native structured output.
        if( $this->tools() )
        {
            $response = $this->completions(
                'v1/chat/completions', 'mistral-large-latest',
                $this->messages( $this->content( $schema->toPrompt( $prompt ), $files ) ),
                $options
            );

            return $response->withStructured( $this->parseJson( $response->text() ) );
        }

        return $this->structuredCompletions(
            'v1/chat/completions', 'mistral-large-latest',
            $prompt, $files, $schema, $options, $mode
        );
    }


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $options = $this->allowed( $options, ['output_dtype'] );

        return $this->embeddings( 'v1/embeddings', 'mistral-embed', $texts, $size, $options, 'output_dimension' );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, ['temperature', 'top_p', 'reasoning_effort'] );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        if( $this->providerTools() ) {
            return TextResponse::fromStream( fn( TextResponse $res ) => $this->runConversation( $res, $messages, $options ) )->resolve();
        }

        return $this->completions(
            'v1/chat/completions', 'mistral-large-latest', $messages, $options
        );
    }


    /**
     * Runs a Mistral conversation (required for provider tools) and returns its result.
     *
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Request options
     * @param RateLimit|null $rateLimit Set to the response's rate limit, left unchanged when it carries none
     * @return array<string, mixed> Conversation result
     */
    private function conversation( array $messages, array $options, ?RateLimit &$rateLimit = null ) : array
    {
        $system = $this->systemPrompt();
        $params = [
            'model' => $this->modelName( 'mistral-large-latest' ),
            'inputs' => array_values( array_filter( $messages, fn( $m ) => ( $m['role'] ?? '' ) !== 'system' ) ),
            'tools' => $this->toolsParam(),
            'completion_args' => $options + ( $this->maxTokens() ? ['max_tokens' => $this->maxTokens()] : [] ),
            'store' => false,
        ] + ( $system ? ['instructions' => $system] : [] );

        return $this->post( 'v1/conversations', array_filter( $params, fn( $v ) => $v !== [] ), $rateLimit );
    }


    /**
     * Returns the non-empty answer texts of the Conversations API result.
     *
     * @param array<string, mixed> $result Conversations API result
     * @return array<int, string> One text per message output
     */
    private function outputTexts( array $result ) : array
    {
        $texts = [];

        /** @var array<int, array<string, mixed>> $outputs */
        $outputs = $result['outputs'] ?? [];

        foreach( $outputs as $output )
        {
            if( ( $output['type'] ?? '' ) !== 'message.output' ) {
                continue;
            }

            $content = $output['content'] ?? '';
            $text = is_array( $content ) ? implode( '', $this->texts( $content ) ) : (string) $content;

            // keep falsy-but-valid content like "0"; skip only empty (mirrors the SSE delta guard)
            if( $text !== '' ) {
                $texts[] = $text;
            }
        }

        return $texts;
    }


    /**
     * Runs the Conversations API and yields the answer text of each message output.
     *
     * The Conversations API is not streamed here, so each text is yielded at once and folded into the
     * response; the same generator backs stream() (iterated) and write() (drained via resolve()).
     *
     * @param TextResponse $res Response to populate
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Request options
     * @return \Generator<int, string> Answer text per message output
     */
    private function runConversation( TextResponse $res, array $messages, array $options ) : \Generator
    {
        $result = $this->conversation( $messages, $options, $rateLimit );
        $texts = $this->outputTexts( $result );

        $meta = $result;
        unset( $meta['outputs'], $meta['usage'] );

        /** @var array<string, mixed> $usage */
        $usage = $result['usage'] ?? [];

        foreach( $texts as $text ) {
            yield $text;
        }

        $res->addAll( $texts )
            ->withReason( $texts ? TextResponse::STOP : TextResponse::UNKNOWN )
            ->withUsage(
                $this->tokens( $usage, ['total_tokens'] ),
                $usage,
            )
            ->withMeta( $meta )
            ->withRateLimit( $rateLimit );
    }
}
