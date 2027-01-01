<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;
use Psr\Http\Message\ResponseInterface;


class Mistral extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search', 'options' => []],
        'web_search_premium' => ['type' => 'web_search_premium', 'options' => []],
        'code_execution' => ['type' => 'code_interpreter', 'options' => []],
        'image_generation' => ['type' => 'image_generation', 'options' => []],
        'document_library' => ['type' => 'document_library', 'options' => ['library_ids']],
    ];

    protected const TOOL_CHOICES = [self::AUTO, self::REQUIRED, self::NONE, 'any'];


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.mistral.ai' ) );
    }


    protected function validate( ResponseInterface $response ) : void
    {
        if( ( $status = $response->getStatusCode() ) < 200 || $status >= 300 )
        {
            $this->throw( match( $status ) {
                422 => 400,
                default => $status
            }, $this->errorMessage( $this->errorData( $response ) ) ?? $response->getReasonPhrase(), $response );
        }
    }


    /**
     * Returns the reasoning effort levels the model supports.
     *
     * Mistral rejects requests with levels not available for the model.
     *
     * @return array<int, string|null> Effort levels for disabled reasoning, small, medium and large budgets
     */
    protected function effortLevels() : array
    {
        $model = (string) $this->modelName();

        return match( 1 ) {
            preg_match( '/^(ministral|codestral|mistral-code|mistral-large-2)/', $model ) => [],
            preg_match( '/^(magistral|mistral-(small|medium|vibe))/', $model ) => ['none', 'none', 'high', 'high'],
            preg_match( '/^mistral-5/', $model ) => [null, 'low', 'high', 'max'],
            default => [null, 'low', 'medium', 'high'],
        };
    }
}
