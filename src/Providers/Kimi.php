<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;


class Kimi extends Base
{
    use CallsTools;
    use OpenaiApi;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.moonshot.ai' ) );
    }


    /**
     * Returns "max_completion_tokens" which replaces the deprecated "max_tokens" parameter.
     *
     * @return string Parameter name
     */
    protected function maxTokensParam() : string
    {
        return 'max_completion_tokens';
    }


    /**
     * Returns the reasoning effort levels of Kimi K3.
     *
     * @return array<int, string|null> Effort levels for disabled reasoning, small, medium and large budgets
     */
    protected function effortLevels() : array
    {
        return [null, 'low', 'high', 'max'];
    }
}
