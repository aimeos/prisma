<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Pixeldojo as Base;
use Aimeos\Prisma\Responses\FileResponse;


class Pixeldojo extends Base implements Imagine
{
    use HasImageSize;

    protected const FILE = Image::class;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        if( count( $images ) > 5 ) {
            throw new BadRequestException( 'P-Image Edit supports up to five images' );
        }

        $options = $this->resize( $options, ['1:1', '16:9', '9:16'], fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio'] );

        if( $images ) {
            $input['images'] = array_values( array_map( $this->url(...), $images ) );
            return $this->submit( 'p-image-edit', $input );
        }

        return $this->submit( 'p-image', $input );
    }


    protected function urls( array $output ) : array
    {
        return is_array( $output['images'] ?? null ) ? $output['images'] : [];
    }
}
