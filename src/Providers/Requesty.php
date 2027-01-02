<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Requesty extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const TOOL_CHOICES = [self::AUTO];


    public function __construct( array $config )
    {
        $site = is_array( $config['site'] ?? null ) ? $config['site'] : [];

        $this->bearer( $config, 'https://router.requesty.ai/v1/' );
        $this->header( 'HTTP-Referer', $site['http_referer'] ?? null );
        $this->header( 'X-Title', $site['x_title'] ?? null );
    }
}
