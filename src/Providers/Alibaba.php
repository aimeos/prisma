<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Alibaba extends Base
{
    use CallsTools;
    use OpenaiApi;


    public function __construct( array $config )
    {
        $this->header( 'Content-Type', 'application/json' );
        $this->bearer( $config, 'https://dashscope-intl.aliyuncs.com' );
    }
}
