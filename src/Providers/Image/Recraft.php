<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Background;
use Aimeos\Prisma\Contracts\Image\Erase;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Inpaint;
use Aimeos\Prisma\Contracts\Image\Isolate;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Contracts\Image\Uncrop;
use Aimeos\Prisma\Contracts\Image\Upscale;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;


class Recraft extends Base
    implements Background, Erase, Imagine, Inpaint, Isolate, Repaint, Uncrop, Upscale
{
    use HasImageSize;

    // Sizes of the model families, other sizes use the aspect ratio
    private const V3_SIZES = [
        '1024x1024', '2048x1024', '1024x2048', '1536x1024', '1024x1536', '1365x1024', '1024x1365', '1280x1024', '1024x1280',
        '1024x1707', '1434x1024', '1024x1434', '1820x1024', '1024x1820',
    ];
    private const V4_SIZES = [
        '1024x1024', '1536x768', '768x1536', '1280x832', '832x1280', '1216x896', '896x1216', '1152x896', '896x1152',
        '832x1344', '1280x896', '896x1280', '1344x768', '768x1344',
    ];
    private const V4_PRO_SIZES = [
        '2048x2048', '3072x1536', '1536x3072', '2560x1664', '1664x2560', '2432x1792', '1792x2432', '2304x1792', '1792x2304',
        '1664x2688', '2560x1792', '1792x2560', '2688x1536', '1536x2688',
    ];
    private const RATIOS = ['1:1', '2:1', '1:2', '3:2', '2:3', '4:3', '3:4', '5:4', '4:5', '6:10', '14:10', '10:14', '16:9', '9:16'];

    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://external.api.recraft.ai' ) );
    }


    public function background( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        $data = ['prompt' => $prompt, 'image_url' => $image->uri()];
        $endpoint = 'replaceBackground';

        if( isset( $options['mask'] ) )
        {
            if( !( $options['mask'] instanceof Image ) ) {
                throw new BadRequestException( 'The background mask must be an Image' );
            }

            $data['mask_url'] = $options['mask']->uri();
            $endpoint = 'generateBackground';
        }

        return $this->request( $endpoint, $data + $this->generationOptions( $options, 'recraftv3' ) );
    }


    public function erase( Image $image, Image $mask, array $options = [] ) : FileResponse
    {
        return $this->request( 'eraseRegion', [
            'image_url' => $image->uri(),
            'mask_url' => $mask->uri(),
        ] + $this->allowed( $options, ['response_format'] ) );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $data = ['prompt' => $prompt];

        if( $images )
        {
            if( count( $images ) > 10 || isset( $options['style_id'] ) ) {
                throw new BadRequestException( 'Use at most 10 style reference images and do not combine them with style_id' );
            }

            foreach( $images as $image )
            {
                if( !( $image instanceof Image ) ) {
                    throw new BadRequestException( 'Style references must be Image objects' );
                }

                $data['style_reference_urls'][] = $image->uri();
            }
        }

        $allowed = $this->generationOptions( $options, $images ? 'recraftv4_styles' : 'recraftv4_1' );
        $model = (string) $allowed['model'];
        $sizes = match( true ) {
            str_starts_with( $model, 'recraftv2' ) || str_starts_with( $model, 'recraftv3' ) => self::V3_SIZES,
            str_contains( $model, 'pro' ) => self::V4_PRO_SIZES,
            default => self::V4_SIZES,
        };
        $allowed += $this->resize( $this->allowed( $options, ['size', 'random_seed'] ), [...$sizes, ...self::RATIOS] );

        return $this->request( 'generations', $data + $allowed );
    }


    public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->request( 'inpaint', [
            'prompt' => $prompt,
            'image_url' => $image->uri(),
            'mask_url' => $mask->uri(),
        ] + $this->generationOptions( $options, 'recraftv3' ) );
    }


    public function isolate( Image $image, array $options = [] ) : FileResponse
    {
        return $this->request( 'removeBackground', [
            'image_url' => $image->uri(),
        ] + $this->allowed( $options, ['response_format'] ) );
    }


    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        $data = [
            'prompt' => $prompt,
            'image_url' => $image->uri(),
        ];

        $allowed = $this->generationOptions( $options, 'recraftv4_1' )
            + $this->allowed( $options, ['strength', 'random_seed'] )
            + ['strength' => 0.5];

        return $this->request( 'imageToImage', $data + $allowed );
    }


    public function uncrop( Image $image, int $top, int $right, int $bottom, int $left, array $options = [] ) : FileResponse
    {
        if( min( $top, $right, $bottom, $left ) < 0 || max( $top, $right, $bottom, $left ) > 4096 ) {
            throw new BadRequestException( 'Outpainting margins must be between 0 and 4096 pixels' );
        }

        if( isset( $options['size'] ) ) {
            throw new BadRequestException( 'Outpainting size cannot be combined with pixel margins' );
        }

        $data = [
            'image_url' => $image->uri(),
            'expand_top' => $top,
            'expand_right' => $right,
            'expand_bottom' => $bottom,
            'expand_left' => $left,
        ];

        $allowed = $this->generationOptions( $options, 'recraftv3' )
            + $this->allowed( $options, ['prompt', 'zoom_out_percentage'] )
            + ['prompt' => 'Extend the image naturally'];

        return $this->request( 'outpaint', $data + $allowed );
    }


    public function upscale( Image $image, int $factor, array $options = [] ) : FileResponse
    {
        $mode = $options['mode'] ?? 'crisp';

        if( !in_array( $mode, ['crisp', 'creative'], true ) ) {
            throw new BadRequestException( 'Upscale mode must be crisp or creative' );
        }

        // Recraft determines the output resolution; its API has no scale parameter.
        return $this->request( $mode . 'Upscale', [
            'image_url' => $image->uri(),
        ] + $this->allowed( $options, ['response_format'] ) );
    }


    /**
     * @param array<string, mixed> $options Provider options
     * @return array<string, mixed> Generation parameters
     */
    protected function generationOptions( array $options, string $default ) : array
    {
        return ['model' => $this->modelName( $default )] + $this->allowed( $options, [
            'n', 'style', 'style_id', 'style_match', 'response_format',
            'negative_prompt', 'text_layout', 'controls'
        ] );
    }


    /**
     * @param array<string, mixed> $data Request parameters
     */
    protected function request( string $endpoint, array $data ) : FileResponse
    {
        $response = $this->client()->post( 'v1/images/' . $endpoint, ['json' => $data] );
        $this->validate( $response );
        $result = $this->fromJson( $response );
        $entries = $result['data'] ?? ( isset( $result['image'] ) ? [$result['image']] : [] );

        if( !is_array( $entries ) || !$entries ) {
            throw new PrismaException( 'No image data found in Recraft response' );
        }

        $files = $this->fileResponse();

        foreach( $entries as $entry )
        {
            if( !is_array( $entry ) ) {
                throw new PrismaException( 'Invalid image data in Recraft response' );
            }

            if( is_string( $entry['b64_json'] ?? null ) && $entry['b64_json'] !== '' )
            {
                $binary = base64_decode( $entry['b64_json'], true );

                if( $binary === false || $binary === '' ) {
                    throw new PrismaException( 'Invalid base64 image in Recraft response' );
                }

                $files->add( Image::fromBinary( $binary ) );
            }
            elseif( is_string( $entry['url'] ?? null ) && $entry['url'] !== '' ) {
                $files->addUrl( $entry['url'], Image::class );
            }
            else {
                throw new PrismaException( 'No image data found in Recraft response' );
            }
        }

        return $files->withMeta( $result )
            ->withUsage( is_numeric( $result['credits'] ?? null ) ? (float) $result['credits'] : null );
    }
}
