<?php

namespace Aimeos\Prisma\Providers\Image;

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
 * like "nano-banana-3". The aspectRatio option is mapped to aspect_ratio and
 * the native aspect_ratio, style and resolution options are passed through,
 * so only send the fields the selected model accepts. Reference images must
 * be public HTTPS URLs.
 */
class Imagineart extends Base implements Imagine
{
    protected const TYPE = 'image';
    protected const OUTPUT = 'images';
    protected const FILE = Image::class;
    protected const RETRY = 3;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $input = ['prompt' => $prompt] + $this->allowed( $options, ['aspect_ratio', 'resolution', 'style'] );

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $input['aspect_ratio'] = $options['aspectRatio'];
        }

        if( !empty( $images ) ) {
            $input['image_urls'] = $this->urls( $images );
        }

        $model = $this->modelName( empty( $images ) ? 'imagineart-2.0' : 'imagineart-2.0-edit' );

        return $this->submit( (string) $model, $input );
    }
}
