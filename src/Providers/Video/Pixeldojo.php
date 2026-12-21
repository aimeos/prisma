<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Pixeldojo as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Video models of the PixelDojo API.
 *
 * Uses "p-video" unless another catalog model is selected with model(). The
 * common aspectRatio option is mapped and the native aspect_ratio, duration,
 * resolution, fps, draft, seed, prompt_upsampling and save_audio options are
 * passed through. The first audio reference sets the video length, an end frame
 * without a start frame is ignored and input media must be public HTTPS URLs.
 */
class Pixeldojo extends Base implements Imagine
{
    protected const OUTPUT = 'video';
    protected const FILE = Video::class;
    protected const MIME = 'video/mp4';
    protected const MAX_BYTES = 512 * 1024 * 1024;

    protected int $pollTimeout = 5520;


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, [
            'aspect_ratio', 'duration', 'resolution', 'fps', 'draft', 'seed', 'prompt_upsampling', 'save_audio'
        ] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        return $this->submit( $this->modelName( 'p-video' ), $input + $this->media( $media ) );
    }


    /**
     * Returns the media fields for the input media.
     *
     * An end frame without a start frame is ignored and only the first audio reference is used.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<string, string> Media fields
     */
    protected function media( array $media ) : array
    {
        $fields = [];
        $start = $media['start'] ?? null;
        $end = $media['end'] ?? null;

        if( $start instanceof Image )
        {
            $fields['image'] = $this->publicUrl( $start );

            if( $end instanceof Image ) {
                $fields['last_frame_image'] = $this->publicUrl( $end );
            }
        }

        foreach( is_array( $media['references'] ?? null ) ? $media['references'] : [] as $file )
        {
            if( $file instanceof Audio ) {
                return $fields + ['audio' => $this->publicUrl( $file )];
            }
        }

        return $fields;
    }
}
