<?php

namespace Aimeos\Prisma\Providers;



/**
 * Shared MartLLM handling.
 *
 * MartLLM serves image and video models of many makers with one API key. Input files
 * can be HTTPS URLs or inline data, which is sent as data URI.
 */
abstract class Martllm extends Base
{
    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( rtrim( $this->config( $config, 'url', 'https://api.martllm.com/v1' ), '/' ) . '/' );
    }
}
