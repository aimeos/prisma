<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Azure extends Base
{
    use CallsTools;
    use OpenaiApi;


    public function __construct( array $config )
    {
        $this->header( 'api-key', $this->apiKey( $config ) );

        if( $url = $this->config( $config, 'url' ) ) {
            $this->baseUrl( rtrim( $url, '/' ) . '/' );
        }
    }
}
