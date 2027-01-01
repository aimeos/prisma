<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;
use Psr\Http\Message\ResponseInterface;


class Deepseek extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const TOOL_CHOICES = [self::AUTO];


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.deepseek.com' ) );
    }


    /**
     * Maps provider-agnostic reasoning control to DeepSeek's thinking option.
     *
     * @return array<string, mixed>
     */
    protected function reasoningParams() : array
    {
        return $this->reasoningEnabled() === false ? ['thinking' => ['type' => 'disabled']] : [];
    }
}
