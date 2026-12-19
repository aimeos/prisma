<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Inpaint;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Contracts\Image\Uncrop;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\NotFoundException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;
use Psr\Http\Message\ResponseInterface;


class Blackforestlabs extends Base implements Imagine, Inpaint, Repaint, Resume, Uncrop
{
    use HasImageSize;

    private const RESULT = '#/v\d+/get_result$#D';


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'x-key', $config['api_key'] );
        $this->header( 'Content-Type', 'application/json' );
        $this->baseUrl( $config['url'] ?? 'https://api.bfl.ai' );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $model = (string) $this->modelName( 'flux-3.1-image' );
        $options = $this->sizeOptions( $model, $options );
        $names = match( $model ) {
            'flux-3.1-image' => ['aspect_ratio', 'bounding_boxes', 'grounding', 'height', 'mode', 'output_format', 'resolution', 'safety_tolerance', 'user', 'webhook_url', 'webhook_secret', 'width'],
            'flux-2-pro', 'flux-2-pro-preview' => ['seed', 'width', 'height', 'safety_tolerance', 'output_format', 'webhook_url', 'webhook_secret'],
            'flux-2-flex' => ['prompt_upsampling', 'input_image_blob_path', 'seed', 'width', 'height', 'guidance', 'steps', 'safety_tolerance', 'output_format', 'webhook_url', 'webhook_secret'],
            'flux-kontext-pro', 'flux-kontext-max' => ['seed', 'aspect_ratio', 'output_format', 'webhook_url', 'webhook_secret', 'prompt_upsampling', 'safety_tolerance'],
            'flux-pro-1.1-ultra' => ['prompt_upsampling', 'seed', 'aspect_ratio', 'safety_tolerance', 'output_format', 'raw', 'image_prompt', 'image_prompt_strength', 'webhook_url', 'webhook_secret'],
            'flux-pro-1.1' => ['image_prompt', 'width', 'height', 'prompt_upsampling', 'seed', 'safety_tolerance', 'output_format', 'webhook_url', 'webhook_secret'],
            'flux-dev' => ['image_prompt', 'width', 'height', 'steps', 'prompt_upsampling', 'seed', 'guidance', 'safety_tolerance', 'output_format', 'webhook_url', 'webhook_secret'],
            default => array_keys( $options )
        };

        $allowed = $this->allowed( $options, $names ) + ['output_format' => 'png'];

        $request = ['prompt' => $prompt] + $allowed + $this->inputs( $model, $images );
        $response = $this->client()->post( 'v1/' . $model, ['json' => $request] );

        return $this->toFileResponse( $response, $this->formatMime( $allowed['output_format'] ) );
    }


    public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
    {
        $model = $this->modelName( 'flux-pro-1.0-fill' );
        $allowed = $this->allowed( $options, [
            'steps', 'prompt_upsampling', 'seed', 'guidance', 'output_format',
            'safety_tolerance', 'webhook_url', 'webhook_secret'
        ] ) + ['output_format' => 'png'];

        $request = ['image' => $image->base64(), 'mask' => $mask->base64(), 'prompt' => $prompt] + $allowed;
        $response = $this->client()->post( 'v1/' . $model, ['json' => $request] );

        return $this->toFileResponse( $response, $this->formatMime( $allowed['output_format'] ) );
    }


    /**
     * Repaints an image using the selected image-editing model.
     *
     * @param Image $image Source image
     * @param string $prompt Description of the requested changes
     * @param array<string, mixed> $options Model-specific generation options
     * @return FileResponse Asynchronous edited image response
     */
    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->imagine( $prompt, [$image], $options );
    }


    /**
     * Resumes polling a job.
     *
     * @param string $jobId Polling URL of the job returned by jobId()
     * @return FileResponse Asynchronous image response
     * @throws BadRequestException If the URL isn't a result URL of Black Forest Labs
     */
    public function resume( string $jobId ) : FileResponse
    {
        return $this->asyncResponse( $this->poll( $jobId ), 2, jobId: $jobId );
    }


    public function uncrop( Image $image, int $top, int $right, int $bottom, int $left, array $options = [] ) : FileResponse
    {
        $model = $this->modelName( 'flux-pro-1.0-expand' );
        $data = [
            'image' => $image->base64(),
            'top' => min( $top, 2048 ),
            'right' => min( $right, 2048 ),
            'bottom' => min( $bottom, 2048 ),
            'left' => min( $left, 2048 ),
        ];
        $allowed = $this->allowed( $options, [
            'guidance', 'output_format', 'prompt', 'prompt_upsampling', 'safety_tolerance',
            'seed', 'steps', 'webhook_url', 'webhook_secret'
        ] ) + ['output_format' => 'png'];

        $request = $data + $allowed;
        $response = $this->client()->post( 'v1/' . $model, ['json' => $request] );

        return $this->toFileResponse( $response, $this->formatMime( $allowed['output_format'] ) );
    }


    /**
     * Returns the input images in the request format of the model.
     *
     * @param string $model Model name
     * @param array<int, Image> $images Input images
     * @return array<string, mixed> Request parameters with the base64 encoded images
     */
    protected function inputs( string $model, array $images ) : array
    {
        if( !( $file = array_shift( $images ) ) ) {
            return [];
        }

        if( $model === 'flux-3.1-image' ) {
            return ['images' => array_map( fn( Image $image ) => $image->base64(), array_merge( [$file], $images ) )];
        }

        if( str_starts_with( $model, 'flux-pro' ) || str_starts_with( $model, 'flux-dev' ) ) {
            return ['input_prompt' => $file->base64()];
        }

        $files = ['input_image' => $file->base64()];

        foreach( $images as $index => $image ) {
            $files['input_image_' . ( $index + 2 )] = $image->base64();
        }

        return $files;
    }


    /**
     * Returns a closure that polls a job and adds its result image.
     *
     * @param string $url Polling URL of the job
     * @param string|null $mimeType Mime type of the image if known from the request, NULL for resumed jobs
     * @return \Closure Polling closure populating the file response
     */
    protected function poll( string $url, ?string $mimeType = null ) : \Closure
    {
        // Never send the API key to hosts outside of Black Forest Labs, e.g. regional ones like api.eu1.bfl.ai,
        // or to other endpoints than the result endpoint
        $uri = $this->jobUrl( $url, self::RESULT, '#^api(\.[a-z0-9-]+)?\.bfl\.ai$#D', 'Invalid Black Forest Labs polling URL' );

        return function( FileResponse $fr ) use ( $uri, $mimeType ) : bool {

            $response = $this->client()->get( $uri, ['allow_redirects' => false] );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $fr->withMeta( $data );
            $status = $data['status'] ?? null;

            // the final result contains the settled cost, which is also available for resumed jobs
            if( is_numeric( $data['cost'] ?? null ) ) {
                $fr->withUsage( (float) $data['cost'] );
            }

            // results are kept for ten minutes only, but an unknown ID isn't reported as failed job
            if( $status === 'Task not found' ) {
                throw new NotFoundException( 'Black Forest Labs job not found or expired' );
            }

            if( in_array( $status, ['Error', 'Content Moderated', 'Request Moderated'], true ) ) {
                throw new FailedException( 'Black Forest Labs job failed: ' . $status );
            }

            if( $status !== 'Ready' ) {
                return false;
            }

            $sample = $data['result']['sample'] ?? $data['sample'] ?? null;

            if( !is_string( $sample ) || $sample === '' ) {
                throw new FailedException( 'No image data found in response' );
            }

            $fr->addUrl( $sample, Image::class, $mimeType );

            return true;
        };
    }


    /**
     * Returns the asynchronous response of a queued job.
     *
     * @param ResponseInterface $response Response of the request queuing the job
     * @param string|null $mimeType Mime type of the image if known from the request
     * @return FileResponse Asynchronous image response
     * @throws FailedException If the response contains no polling URL
     */
    protected function toFileResponse( ResponseInterface $response, ?string $mimeType = null ) : FileResponse
    {
        $this->validate( $response );
        $data = $this->fromJson( $response );

        if( !is_string( $data['polling_url'] ?? null ) || $data['polling_url'] === '' ) {
            throw new FailedException( 'No polling URL in response' );
        }

        $url = $data['polling_url'];
        $cost = $data['cost'] ?? 0;

        return $this->asyncResponse( $this->poll( $url, $mimeType ), 2, jobId: $url )
            ->withUsage( is_numeric( $cost ) ? (float) $cost : 0 );
    }


    /**
     * Replaces the unified size by the size options of the model.
     *
     * @param string $model Model name
     * @param array<string, mixed> $options Provider options
     * @return array<string, mixed> Options with the native size options
     */
    private function sizeOptions( string $model, array $options ) : array
    {
        $dimensions = fn( $size, $width, $height ) => ['width' => $width, 'height' => $height];

        return match( $model ) {
            'flux-3.1-image' => $this->resize( $options,
                fn( $width, $height ) => $width * $height >= 250000 && $width * $height <= 16822272 && max( $width, $height ) <= 8 * min( $width, $height ),
                $dimensions
            ),
            'flux-kontext-pro', 'flux-kontext-max', 'flux-pro-1.1-ultra' => $this->resize( $options,
                fn( $width, $height ) => $width * 9 <= $height * 21 && $height * 9 <= $width * 21,
                fn( $size, $width, $height ) => ['aspect_ratio' => $this->ratio( $width, $height )]
            ),
            'flux-2-pro', 'flux-2-pro-preview', 'flux-2-flex' => $this->resize( $options,
                fn( $width, $height ) => $width % 16 + $height % 16 === 0 && min( $width, $height ) >= 64 && $width * $height <= 4194304,
                $dimensions
            ),
            'flux-pro-1.1', 'flux-dev' => $this->resize( $options,
                fn( $width, $height ) => $width % 32 + $height % 32 === 0 && min( $width, $height ) >= 256 && max( $width, $height ) <= 1440,
                $dimensions
            ),
            default => $options
        };
    }
}
