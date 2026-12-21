<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Erase;
use Aimeos\Prisma\Contracts\Video\Isolate;
use Aimeos\Prisma\Contracts\Video\Relocate;
use Aimeos\Prisma\Contracts\Video\Upscale;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Bria as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Video models of the Bria API v2.
 *
 * All requests are asynchronous and polled until the video is ready. Input files
 * must be public HTTPS URLs because the API fetches them while the request runs.
 */
class Bria extends Base implements Erase, Isolate, Relocate, Upscale
{
    protected const FILE = Video::class;
    protected const MAX_BYTES = 512 * 1024 * 1024;
    protected const RESULT = 'video_url';
    protected const RETRY = 10;


    public function erase( Video $video, Video $mask, array $options = [] ) : FileResponse
    {
        return $this->request( 'video/edit/erase', [
            'video' => $this->httpsUrl( $video ),
            'mask' => $this->httpsUrl( $mask ),
        ] + $this->allowed( $options, ['auto_trim', 'output_container_and_codec', 'preserve_audio'] ), sync: false );
    }


    public function isolate( Video $video, array $options = [] ) : FileResponse
    {
        return $this->request( 'video/edit/remove_background', [
            'video' => $this->httpsUrl( $video ),
        ] + $this->allowed( $options, [
            'auto_zoom', 'background_color', 'output_container_and_codec', 'preserve_audio', 'spill_suppression'
        ] ), sync: false );
    }


    public function relocate( Video $video, Image|Video $bgfile, array $options = [] ) : FileResponse
    {
        return $this->request( 'video/edit/replace_background', [
            'video' => $this->httpsUrl( $video ),
            'background_url' => $this->httpsUrl( $bgfile ),
        ] + $this->allowed( $options, ['output_container_and_codec', 'preserve_audio'] ), sync: false );
    }


    public function upscale( Video $video, int $factor, array $options = [] ) : FileResponse
    {
        if( $factor !== 2 && $factor !== 4 ) {
            throw new BadRequestException( 'Bria upscale factor must be 2 or 4' );
        }

        return $this->request( 'video/edit/increase_resolution', [
            'video' => $this->httpsUrl( $video ),
            'desired_increase' => $factor,
        ] + $this->allowed( $options, ['output_container_and_codec', 'preserve_audio'] ), sync: false );
    }
}
