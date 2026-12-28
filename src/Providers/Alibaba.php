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
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->header( 'Content-Type', 'application/json' );
        $this->baseUrl( $this->config( $config, 'url', 'https://dashscope-intl.aliyuncs.com' ) );
    }
}
