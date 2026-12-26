<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;


class Kimi extends Base
{
    use CallsTools;
    use OpenaiApi {
        completionParams as openaiCompletionParams;
    }


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.moonshot.ai' ) );
    }


    /**
     * Builds a Kimi chat-completions request.
     *
     * Kimi K3 uses max_completion_tokens instead of the deprecated max_tokens.
     *
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Provider specific options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $stream Whether to enable SSE streaming
     * @return array<string, mixed> Request payload
     */
    protected function completionParams( string $defaultModel, array $messages, array $options, int $step, bool $stream ) : array
    {
        $params = $this->openaiCompletionParams( $defaultModel, $messages, $options, $step, $stream );

        if( isset( $params['max_tokens'] ) )
        {
            $params['max_completion_tokens'] = $params['max_tokens'];
            unset( $params['max_tokens'] );
        }

        return $params;
    }


    /**
     * Returns the reasoning effort levels of Kimi K3.
     *
     * @return array<int, string> Effort levels for small, medium and large thinking budgets
     */
    protected function effortLevels() : array
    {
        return ['low', 'high', 'max'];
    }
}
