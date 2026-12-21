<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Pixelrouter as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Video models of the Pixel Router API.
 *
 * Uses the "auto" model unless another catalog model is selected with model().
 * The common duration and aspectRatio options are mapped and the native
 * aspect_ratio, max_cost and resolution options are passed through. Start and end frames
 * must be public HTTPS URLs and an end frame needs a start frame. The polling
 * timeout covers the 90 minute server deadline plus the final status request.
 */
class Pixelrouter extends Base implements Imagine
{
    protected const TYPE = 'video';
    protected const FILE = Video::class;
    protected const MIME = 'video/mp4';
    protected const LIMIT = 0.80;
    protected const MAX_BYTES = 512 * 1024 * 1024;

    protected int $pollTimeout = 5520;


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'duration', 'max_cost', 'resolution'] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        return $this->submit( $input + $this->frames( $media ) );
    }


    /**
     * Returns the frame fields for the input media.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<string, string> Frame fields
     */
    protected function frames( array $media ) : array
    {
        $start = $media['start'] ?? null;
        $end = $media['end'] ?? null;

        if( !( $start instanceof Image ) ) {
            return [];
        }

        $fields = ['first_frame' => $this->publicUrl( $start )];

        if( $end instanceof Image ) {
            $fields['last_frame'] = $this->publicUrl( $end );
        }

        return $fields;
    }
}
