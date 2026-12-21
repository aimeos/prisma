<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Imagineart as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Image models of the ImagineArt API.
 *
 * Text prompts use "imagineart-2.0" and reference images switch to the
 * "imagineart-2.0-edit" model. Any other catalog model can be selected with
 * model(), e.g. "imagineart-1.5-pro" for the style option or a partner model
 * like "nano-banana-3". The size option is mapped to the aspect ratios of the
 * default models and the native aspect_ratio, style and resolution options are
 * passed through, so only send the fields the selected model accepts.
 * Reference images must be public HTTPS URLs.
 */
class Imagineart extends Base implements Imagine
{
    use HasImageSize;

    // Supported aspect ratios of the default models
    private const RATIOS = ['1:1', '16:9', '9:16'];

    protected const TYPE = 'image';
    protected const OUTPUT = 'images';
    protected const FILE = Image::class;
    protected const RETRY = 3;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'resolution', 'style'] );

        if( !empty( $images ) ) {
            $input['image_urls'] = $this->publicUrls( $images );
        }

        $model = $this->modelName( empty( $images ) ? 'imagineart-2.0' : 'imagineart-2.0-edit' );

        return $this->submit( (string) $model, $input );
    }
}
