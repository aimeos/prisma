<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Pixelrouter as Base;
use Aimeos\Prisma\Responses\FileResponse;


class Pixelrouter extends Base implements Imagine
{
    protected const LIMIT = 0.80;
    protected const TYPE = 'video';
    protected const FILE = Video::class;


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'duration', 'resolution'] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        if( array_diff_key( array_filter( $media ), ['start' => true, 'end' => true] )
            || ( isset( $media['end'] ) && !isset( $media['start'] ) ) ) {
            throw new BadRequestException( 'Expected a start image and optional end image' );
        }

        foreach( ['start' => 'first_frame', 'end' => 'last_frame'] as $name => $field )
        {
            if( isset( $media[$name] ) )
            {
                if( !( $media[$name] instanceof Image ) ) {
                    throw new BadRequestException( 'Expected image frames' );
                }

                $input[$field] = $this->url( $media[$name] );
            }
        }

        return $this->submit( $input );
    }
}
