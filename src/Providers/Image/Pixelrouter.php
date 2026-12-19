<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Pixelrouter as Base;
use Aimeos\Prisma\Responses\FileResponse;


class Pixelrouter extends Base implements Imagine
{
    use HasImageSize;

    // Supported aspect ratios of the default models
    private const RATIOS = ['1:1', '16:9', '9:16'];

    protected const TYPE = 'image';
    protected const FILE = Image::class;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'resolution'] );

        if( !empty( $images ) ) {
            $input['reference_images'] = array_values( array_map( $this->url(...), $images ) );
        }

        return $this->submit( $input );
    }
}
