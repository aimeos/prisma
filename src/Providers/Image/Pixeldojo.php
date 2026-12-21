<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Pixeldojo as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Image models of the PixelDojo API.
 *
 * Uses "p-image" for prompts and "p-image-edit" with reference images unless
 * another catalog model is selected with model(). The size option is mapped
 * to the supported aspect ratios and the native aspect_ratio, seed, width and
 * height options are passed through. Reference images must be public HTTPS URLs.
 */
class Pixeldojo extends Base implements Imagine
{
    use HasImageSize;

    // Supported aspect ratios of the default models
    private const RATIOS = ['1:1', '2:3', '3:2', '3:4', '4:3', '9:16', '16:9'];

    protected const OUTPUT = 'images';
    protected const FILE = Image::class;
    protected const RETRY = 2;

    protected int $pollTimeout = 1800;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'seed', 'width', 'height'] );

        if( !empty( $images ) ) {
            $input['images'] = $this->publicUrls( $images );
        }

        return $this->submit( $this->modelName( empty( $images ) ? 'p-image' : 'p-image-edit' ), $input );
    }
}
