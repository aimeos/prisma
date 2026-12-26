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


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.mistral.ai' ) );
    }


    /**
     * Maps the tool choice to the values supported by Mistral.
     *
     * Mistral accepts "auto", "none" and forces tool use with either "any" or
     * "required"; unsupported choices are omitted.
     *
     * @return string|null Mapped tool_choice value or null to omit
     */
    protected function toolChoiceParam() : ?string
    {
        return in_array( $choice = $this->toolChoice(), ['auto', 'required', 'any', 'none'], true ) ? $choice : null;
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
     * Maps the thinking budget to an effort level the model supports.
     *
     * Mistral rejects requests with levels not available for the model.
     *
     * @return string|null Effort level or null to use the model default
     */
    private function effort() : ?string
    {
        if( !( $budget = $this->thinkingBudget() ) ) {
            return null;
        }

        $model = (string) $this->modelName();

        // models without adjustable reasoning
        if( preg_match( '/^(ministral|codestral|mistral-code|mistral-large-2)/', $model ) ) {
            return null;
        }

        [$small, $medium, $large] = match( true ) {
            str_starts_with( $model, 'mistral-5' ) => ['low', 'high', 'max'],
            (bool) preg_match( '/^(magistral|mistral-(small|medium|vibe))/', $model ) => ['none', 'high', 'high'],
            default => ['low', 'medium', 'high'],
        };

        return match( true ) {
            $budget <= 1024 => $small,
            $budget <= 8192 => $medium,
            default => $large,
        };
    }
}
