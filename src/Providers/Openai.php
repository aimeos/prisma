<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Openai extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search', 'options' => ['allowed_domains', 'search_context_size', 'user_location'], 'except' => [self::STRUCT]],
        'code_execution' => ['type' => 'code_interpreter', 'container' => ['type' => 'auto'], 'options' => ['container']],
        'file_search' => ['type' => 'file_search', 'options' => ['vector_store_ids', 'max_num_results']],
    ];


    public function __construct( array $config )
    {
        $this->header( 'OpenAI-Organization', $config['organization'] ?? null );
        $this->header( 'OpenAI-Project', $config['project'] ?? null );
        $this->header( 'authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.openai.com' ) );
    }


    /**
     * Returns the reasoning effort levels.
     *
     * OpenAI models can't disable reasoning entirely, "minimal" is the least expensive level.
     *
     * @return array<int, string|null> Effort levels for disabled reasoning, small, medium and large budgets
     */
    protected function effortLevels() : array
    {
        return ['minimal', 'low', 'medium', 'high'];
    }
}
