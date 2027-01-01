<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Z extends Base
{
    use CallsTools;
    use OpenaiApi;

    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search'],
    ];

    protected const TOOL_CHOICES = [self::AUTO];


    public function __construct( array $config )
    {
        $this->bearer( $config, 'https://api.z.ai' );
    }
}
