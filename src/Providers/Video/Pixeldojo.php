<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Pixeldojo as Base;
use Aimeos\Prisma\Responses\FileResponse;


class Pixeldojo extends Base implements Imagine
{
    protected const FILE = Video::class;
    protected const MIME = 'video/mp4';
    protected const MAX_BYTES = 512 * 1024 * 1024;

    protected int $pollTimeout = 5520;


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'duration', 'resolution', 'fps', 'draft'] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        if( isset( $media['end'] ) && !isset( $media['start'] ) ) {
            throw new BadRequestException( 'A final frame requires a starting frame' );
        }

        foreach( ['start' => 'image', 'end' => 'last_frame_image'] as $key => $field ) {
            if( isset( $media[$key] ) ) {
                if( !( $media[$key] instanceof Image ) ) {
                    throw new BadRequestException( 'PixelDojo frames must be images' );
                }

                $input[$field] = $this->url( $media[$key] );
            }
        }

        return $this->submit( 'p-video', $input );
    }


    protected function urls( array $output ) : array
    {
        return isset( $output['video'] ) ? [$output['video']] : [];
    }
}
