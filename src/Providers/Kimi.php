<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Kimi extends Base
{
    use CallsTools;
    use OpenaiApi;


    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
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
