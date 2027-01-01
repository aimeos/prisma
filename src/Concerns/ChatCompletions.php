<?php

namespace Aimeos\Prisma\Concerns;

use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Schema\Schema;


/**
 * Stream, structure and write methods for OpenAI-compatible chat completions APIs.
 *
 * Requires a Base provider using OpenaiApi and these constants in the class using the trait:
 * - ENDPOINT: Chat completions path relative to the base URL
 * - MODEL: Default model name
 * - OPTIONS: Names of the options passed to the API
 */
trait ChatCompletions
{
    public function stream( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, static::OPTIONS );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        return $this->streamCompletions( static::ENDPOINT, static::MODEL, $messages, $options );
    }


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $mode = $options['mode'] ?? null;
        $options = $this->allowed( $options, static::OPTIONS );

        return $this->structuredCompletions( static::ENDPOINT, static::MODEL, $prompt, $files, $schema, $options, $mode );
    }


    public function write( string $prompt, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, static::OPTIONS );
        $messages = $this->messages( $this->content( $prompt, $files ) );

        return $this->completions( static::ENDPOINT, static::MODEL, $messages, $options );
    }
}
