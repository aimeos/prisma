<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;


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
     * Returns the URLs or data URIs of the input images.
     *
     * @param mixed $files Input files, all except images are skipped
     * @return array<int, string> URLs or data URIs
     */
    protected function uris( mixed $files ) : array
    {
        $images = array_filter( is_array( $files ) ? $files : [], fn( mixed $file ) : bool => $file instanceof Image );

        return array_values( array_map( fn( Image $image ) : string => $image->uri(), $images ) );
    }
}
