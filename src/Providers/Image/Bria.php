<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Background;
use Aimeos\Prisma\Contracts\Image\Erase;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Inpaint;
use Aimeos\Prisma\Contracts\Image\Isolate;
use Aimeos\Prisma\Contracts\Image\Relocate;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Contracts\Image\Uncrop;
use Aimeos\Prisma\Contracts\Image\Upscale;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Bria as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Image models of the Bria API v2.
 *
 * Requests are sent synchronously, so the result is returned in the response, except for
 * upscale() and imagine() with 4MP resolution, which Bria only supports asynchronously and
 * which are polled until the image is ready.
 */
class Bria
    extends Base
    implements Background, Erase, Imagine, Inpaint, Isolate, Relocate, Repaint, Uncrop, Upscale
{
    use HasImageSize;

    protected const FILE = Image::class;
    protected const RESULT = 'image_url';

    // Aspect ratios supported by image generation
    private const RATIOS = [
        '1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '16:10', '10:16',
        '2:1', '1:2', '21:9', '9:21', '3:1', '1:3', '4:1', '1:4', '5:1', '1:5'
    ];


    public function background( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit/replace_background', [
            'image' => $image->source(),
            'prompt' => $prompt,
        ] + $this->allowed( $options, [
            'force_background_detection', 'mode', 'negative_prompt', 'original_quality', 'refine_prompt', 'seed'
        ] ) );
    }


    public function erase( Image $image, Image $mask, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit/erase', [
            'image' => $image->source(),
            'mask' => $mask->source(),
        ] + $this->allowed( $options, ['mask_type', 'preserve_alpha'] ) );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        if( count( $images ) > 1 ) {
            throw new BadRequestException( 'Bria imagine supports one reference image only' );
        }

        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $input = ['prompt' => $prompt] + $this->allowed( $options, [
            'aspect_ratio', 'output_type', 'resolution', 'seed', 'structured_prompt', 'style'
        ] );

        if( !empty( $images ) ) {
            $input['images'] = [reset( $images )->source()];
        }

        // 4MP images are only available asynchronously
        return $this->request( 'image/generate', $input, sync: ( $input['resolution'] ?? null ) !== '4MP' );
    }


    public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit/gen_fill', [
            'image' => $image->source(),
            'mask' => $mask->source(),
            'prompt' => $prompt,
        ] + $this->allowed( $options, ['negative_prompt', 'preserve_alpha', 'refine_prompt', 'seed'] ) );
    }


    public function isolate( Image $image, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit/remove_background', [
            'image' => $image->source(),
        ] + $this->allowed( $options, ['model', 'preserve_alpha', 'prompt'] ) );
    }


    public function relocate( Image $image, Image $bgimage, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit/replace_background', [
            'image' => $image->source(),
            'ref_images' => [$bgimage->source()],
        ] + $this->allowed( $options, [
            'enhance_ref_images', 'force_background_detection', 'mode', 'original_quality', 'prompt', 'seed'
        ] ) );
    }


    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->request( 'image/edit', [
            'images' => [$image->source()],
            'instruction' => $prompt,
        ] + $this->allowed( $options, ['aspect_ratio', 'output_type', 'seed'] ) );
    }


    public function uncrop( Image $image, int $top, int $right, int $bottom, int $left, array $options = [] ) : FileResponse
    {
        [$width, $height] = $image->size();

        return $this->request( 'image/edit/expand', [
            'image' => $image->source(),
            'canvas_size' => [$width + $left + $right, $height + $top + $bottom],
            'original_image_size' => [$width, $height],
            'original_image_location' => [$left, $top],
        ] + $this->allowed( $options, ['negative_prompt', 'preserve_alpha', 'prompt', 'seed'] ) );
    }


    public function upscale( Image $image, int $factor, array $options = [] ) : FileResponse
    {
        if( $factor < 1 || $factor > 8 ) {
            throw new BadRequestException( 'Bria upscale factor must be between 1 and 8' );
        }

        // Upscaling is only available asynchronously
        return $this->request( 'image/upscale/exact', [
            'image' => $image->source(),
            'upscale_factor' => $factor,
        ] + $this->allowed( $options, ['input_sharpness', 'output_type', 'preserve_alpha', 'seed'] ), sync: false );
    }
}
