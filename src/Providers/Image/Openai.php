<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageResponse;
use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Describe;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Inpaint;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Openai as Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;


class Openai extends Base implements Describe, Imagine, Inpaint
{
    // Sizes supported by the models, gpt-image-2.6 supports any size
    private const SIZES = [
        'gpt-image-1' => ['1536x1024', '1024x1536', '1024x1024', 'auto'],
        'dall-e-3' => ['1792x1024', '1024x1792', '1024x1024', 'auto'],
        'dall-e-2' => ['1024x1024', '512x512', '256x256', 'auto'],
    ];

    use HasImageResponse;
    use HasImageSize;


    public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
    {
        $input = $this->responsesInput( $this->summary( $lang ), [$image] );

        return $this->responses( 'v1/responses', 'gpt-6.1-sol', $input, $this->allowed( $options, ['temperature', 'top_p', 'reasoning'] ) );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $response = $this->client()->post( 'v1/images/generations', ['json' => $this->params( $prompt, $options )] );

        return $this->toFileResponse( $response );
    }


    public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
    {
        $params = $this->params( $prompt, $options, 'gpt-image-2.6-sunburst' );
        $request = $this->payload( $params, ['image' => $image, 'mask' => $this->mask( $mask )] );
        $response = $this->client()->post( 'v1/images/edits', ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    protected function mask( Image $image ) : Image
    {
        if( ( $mask = imagecreatefromstring( (string) $image->binary() ) ) === false ) {
            throw new PrismaException( 'Invalid image/mask data' );
        }

        if( ( $stream = fopen( 'php://memory', 'r+' ) ) === false ) {
            throw new PrismaException( 'Unable to create image stream' );
        }

        imagesavealpha( $mask, true );
        imagealphablending( $mask, false );

        $width = imagesx( $mask );
        $height = imagesy( $mask );

        if( ( $transparent = imagecolorallocatealpha( $mask, 255, 255, 255, 127 ) ) === false ) {
            throw new PrismaException( 'Unable to allocate transparent color' );
        }

        for( $y = 0; $y < $height; $y++ )
        {
            for( $x = 0; $x < $width; $x++ )
            {
                if( ( imagecolorat( $mask, $x, $y ) & 0xFF ) === 0xFF ) { // white pixel
                    imagesetpixel( $mask, $x, $y, $transparent );
                }
            }
        }

        imagepng( $mask, $stream );
        rewind( $stream );

        $png = stream_get_contents( $stream );

        fclose( $stream );

        return Image::fromBinary( $png, 'image/png' );
    }


    /**
     * Builds the parameters for the image requests.
     *
     * @param string $prompt Prompt describing the image
     * @param array<string, mixed> $options Provider specific options
     * @param string|null $model Optional model name
     * @return array<string, mixed>
     */
    protected function params( string $prompt, array $options, ?string $model = null ) : array
    {
        $model = $this->modelName( $model ?? 'gpt-image-2.6-sunburst' );
        $data = ['model' => $model, 'prompt' => $prompt];

        $names = match( $model ) {
            'gpt-image-1', 'gpt-image-2.6-flare', 'gpt-image-2.6-sunburst' => ['background', 'moderation', 'output_compression', 'output_format'],
            'dall-e-3' => ['style'],
            default => [],
        };

        $sizes = in_array( $model, ['gpt-image-2.6-flare', 'gpt-image-2.6-sunburst'] ) ? null : self::SIZES[$model] ?? ['auto'];

        $allowed = $this->allowed( $options, array_merge( $names, ['quality', 'size', 'user'] ) );
        $allowed = $this->sanitize( $this->resize( $allowed, $sizes ), [
            'background' => match( $model ) {
                'gpt-image-1', 'gpt-image-2.6-flare', 'gpt-image-2.6-sunburst' => ['transparent', 'opaque', 'auto'],
                default => [],
            },
            'moderation' => match( $model ) {
                'gpt-image-1', 'gpt-image-2.6-flare', 'gpt-image-2.6-sunburst' => ['low', 'auto'],
                default => [],
            },
            'output_format' => match( $model ) {
                'gpt-image-1', 'gpt-image-2.6-flare', 'gpt-image-2.6-sunburst' => ['png', 'jpeg', 'webp'],
                default => [],
            },
            'quality' => match( $model ) {
                'gpt-image-1', 'gpt-image-2.6-flare', 'gpt-image-2.6-sunburst' => ['low', 'medium', 'high', 'auto'],
                'dall-e-3' => ['standard', 'hd'],
                'dall-e-2' => ['standard'],
                default => [],
            },
            'size' => $sizes,
            'style' => match( $model ) {
                'dall-e-3' => ['vivid', 'natural'],
                default => [],
            },
        ] );

        return $data + $allowed;
    }
}
