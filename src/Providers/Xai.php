<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Psr\Http\Message\ResponseInterface;


class Xai extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search', 'options' => ['blocked_domains' => 'excluded_domains', 'search_context_size']],
        'code_execution' => ['type' => 'code_interpreter', 'options' => []],
    ];

    protected const TOOL_CHOICES = [self::AUTO, self::REQUIRED];


    public function __construct( array $config )
    {
        $this->bearer( $config, 'https://api.x.ai' );
    }
}
