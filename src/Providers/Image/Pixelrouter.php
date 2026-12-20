<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Pixelrouter as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Image models of the Pixel Router API.
 *
 * Uses the "auto" model unless another catalog model is selected with model().
 * The size option is mapped to the common aspect ratios and the native
 * aspect_ratio, max_cost and resolution options are passed through. Reference images
 * must be public HTTPS URLs.
 */
class Pixelrouter extends Base implements Imagine
{
    use HasImageSize;

    // Common aspect ratios of the catalog models
    private const RATIOS = ['1:1', '16:9', '9:16'];

    protected const TYPE = 'image';
    protected const FILE = Image::class;
    protected const LIMIT = 0.10;

    protected int $pollTimeout = 1800;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'max_cost', 'resolution'] );

        if( !empty( $images ) ) {
            $input['reference_images'] = array_values( array_map( $this->url(...), $images ) );
        }

        return $this->submit( $input );
    }
}
