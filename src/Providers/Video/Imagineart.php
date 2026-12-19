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
 * native fields are passed through, so only send the fields the selected
 * model accepts. Input media must be public HTTPS URLs.
 */
class Imagineart extends Base implements Imagine
{
    protected const OUTPUT = 'videos';
    protected const FILE = Video::class;
    protected const MIME = 'video/mp4';


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, [
            'aspect_ratio', 'audio_url', 'duration', 'end_image_url', 'generate_audio',
            'image_url', 'reference_audio_urls', 'reference_image_urls', 'resolution', 'video_url',
        ] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        if( is_bool( $options['audio'] ?? null ) ) {
            $input['generate_audio'] = $options['audio'];
        }

        $references = is_array( $media['references'] ?? null ) ? $media['references'] : [];
        $images = array_filter( $references, fn( mixed $file ) : bool => $file instanceof Image );
        $audios = array_filter( $references, fn( mixed $file ) : bool => $file instanceof Audio );
        $start = ( $media['start'] ?? null ) instanceof Image ? $media['start'] : null;
        $end = ( $media['end'] ?? null ) instanceof Image ? $media['end'] : null;

        // frames take precedence over references, an end frame needs a start frame
        if( $start ) {
            $input['image_url'] = $this->url( $start );

            if( $end ) {
                $input['end_image_url'] = $this->url( $end );
            }

            $default = 'seedance-2.5-frames';
        } elseif( !empty( $images ) || !empty( $audios ) ) {
            if( !empty( $images ) ) {
                $input['reference_image_urls'] = $this->urls( $images );
            }

            if( !empty( $audios ) ) {
                $input['reference_audio_urls'] = $this->urls( $audios );
            }

            $default = 'seedance-2.5-references';
        } else {
            $default = 'seedance-2.5';
        }

        $model = (string) $this->modelName( $default );

        // some catalog models expect the duration as string instead of a number
        if( isset( $input['duration'] ) && is_int( $input['duration'] )
            && preg_match( '/^(kling-(2\.6|3\.0|4\.0)|magi-)/', $model )
        ) {
            $input['duration'] = (string) $input['duration'];
        }

        return $this->submit( 'video', $model, $input );
    }
}
