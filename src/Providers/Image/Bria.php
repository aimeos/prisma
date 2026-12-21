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
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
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
    implements Background, Erase, Imagine, Inpaint, Isolate, Relocate, Repaint, Resume, Uncrop, Upscale
{
    use HasImageSize;

    // Aspect ratios supported by image generation
    private const RATIOS = [
        '1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '16:10', '10:16',
        '2:1', '1:2', '21:9', '9:21', '3:1', '1:3', '4:1', '1:4', '5:1', '1:5'
    ];

    // Polling interval in seconds
    private const RETRY = 5;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'api_token', $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://engine.prod.bria-api.com/v2/' ) );

        $this->pollTimeout( $config );
    }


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


    /**
     * Continues polling an asynchronous request.
     *
     * @param string $jobId Bria request ID returned by jobId()
     * @return FileResponse Asynchronous image response
     */
    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), self::RETRY, $this->pollTimeout, $jobId );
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


    /**
     * Returns the meta data of a Bria response.
     *
     * @param array<string, mixed> $data Decoded response data
     * @return array<string, mixed> Response fields and result fields except the image URL
     */
    protected function meta( array $data ) : array
    {
        $result = is_array( $data['result'] ?? null ) ? $data['result'] : [];

        return array_diff_key( $data, ['result' => null] ) + array_diff_key( $result, ['image_url' => null] );
    }


    /**
     * Returns a closure that polls an asynchronous Bria request.
     *
     * @param string $id Bria request ID
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'status/' . rawurlencode( $id ) );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $result->withMeta( ['request_id' => $id] + $this->meta( $data ) );

            $status = $data['status'] ?? null;

            if( $status === 'COMPLETED' ) {
                $result->addUrl( $this->url( $data ), Image::class );
                return true;
            }

            // unknown states stop waiting but aren't failed requests, so they can be resumed later
            return match( $status ) {
                'IN_PROGRESS' => false,
                'ERROR' => throw new FailedException( $this->errorMessage( $data ) ?: 'Bria request failed' ),
                default => throw new PrismaException( 'Unknown Bria request status' ),
            };
        };
    }


    /**
     * Sends the request synchronously if possible and polls asynchronous requests.
     *
     * @param string $path Endpoint path relative to the base URL
     * @param array<string, mixed> $input Request fields
     * @param bool $sync FALSE if Bria supports the request asynchronously only
     * @return FileResponse Image response
     */
    protected function request( string $path, array $input, bool $sync = true ) : FileResponse
    {
        $response = $this->client()->post( $path, ['json' => $input + ( $sync ? ['sync' => true] : [] )] );
        $this->validate( $response );

        $data = $this->fromJson( $response );

        if( isset( $data['result'] ) ) {
            return $this->fileResponse()->addUrl( $this->url( $data ), Image::class )->withMeta( $this->meta( $data ) );
        }

        // Bria may still accept synchronous requests as asynchronous ones
        $id = $data['request_id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No Bria request ID in response' );
        }

        return $this->resume( $id );
    }


    /**
     * Returns the image URL of a completed request.
     *
     * @param array<string, mixed> $data Decoded response data
     * @return string Image URL
     * @throws FailedException If the response contains no image URL
     */
    protected function url( array $data ) : string
    {
        $url = is_array( $data['result'] ?? null ) ? ( $data['result']['image_url'] ?? null ) : null;

        if( !is_string( $url ) || $url === '' ) {
            throw new FailedException( 'No image URL in Bria response' );
        }

        return $url;
    }
}
