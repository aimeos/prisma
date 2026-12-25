<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;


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
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( rtrim( $this->config( $config, 'url', 'https://api.martllm.com/v1' ), '/' ) . '/' );
    }


    /**
     * Returns the URLs or data URIs of the input files.
     *
     * @param array<int|string, mixed> $files Input files
     * @return array<int, string> URLs or data URIs
     */
    protected function uris( array $files ) : array
    {
        $list = [];

        foreach( $files as $file )
        {
            if( $file instanceof File ) {
                $list[] = $file->uri();
            }
        }

        return $list;
    }
}
