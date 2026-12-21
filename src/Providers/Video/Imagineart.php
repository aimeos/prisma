<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Imagineart as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Video models of the ImagineArt API.
 *
 * Prompts use "seedance-2.5", a start frame switches to
 * "seedance-2.5-frames" and reference media to "seedance-2.5-references".
 * Any other catalog model can be selected with model(), e.g. "kling-4.5",
 * and must then support the media passed. The common duration, aspectRatio,
 * resolution and audio options are mapped to the catalog fields and the
 * native fields are passed through as given, so only send the fields and
 * types the selected model accepts, e.g. the duration as string ("5") for
 * models like "kling-4.0". Input media must be public HTTPS URLs.
 */
class Imagineart extends Base implements Imagine
{
    protected const TYPE = 'video';
    protected const OUTPUT = 'videos';
    protected const FILE = Video::class;
    protected const MIME = 'video/mp4';


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'duration', 'generate_audio', 'resolution'] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        if( is_bool( $options['audio'] ?? null ) ) {
            $input['generate_audio'] = $options['audio'];
        }

        $fields = $this->media( $media );
        $default = match( true ) {
            isset( $fields['image_url'] ) => 'seedance-2.5-frames',
            !empty( $fields ) => 'seedance-2.5-references',
            default => 'seedance-2.5',
        };

        return $this->submit( (string) $this->modelName( $default ), $input + $fields );
    }


    /**
     * Returns the media fields for the input media.
     *
     * Frames take precedence over references and an end frame without a start frame is ignored.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<string, mixed> Media fields
     */
    protected function media( array $media ) : array
    {
        $start = $media['start'] ?? null;
        $end = $media['end'] ?? null;

        if( $start instanceof Image )
        {
            $fields = ['image_url' => $this->publicUrl( $start )];

            if( $end instanceof Image ) {
                $fields['end_image_url'] = $this->publicUrl( $end );
            }

            return $fields;
        }

        $references = is_array( $media['references'] ?? null ) ? $media['references'] : [];
        return array_filter( [
            'reference_image_urls' => $this->publicUrls( array_filter( $references, fn( $file ) => $file instanceof Image ) ),
            'reference_audio_urls' => $this->publicUrls( array_filter( $references, fn( $file ) => $file instanceof Audio ) ),
        ] );
    }
}
