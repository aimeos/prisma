<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Cancel;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Martllm as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Video models of the MartLLM API.
 *
 * Uses HappyWan (text, first and last frame to video) unless another model is set by
 * model(). The common duration, aspectRatio and audio options are mapped and the native
 * options are passed through. Finished videos are downloaded from the configured API host
 * because they need the API key.
 */
class Martllm extends Base implements Cancel, Imagine, Resume
{
    /** Polling interval in seconds, MartLLM recommends 5 to 10 */
    private const RETRY = 10;

    /** Maximum size of a downloaded video in bytes unless the maximum response size is larger */
    private const MAX_BYTES = 512 * 1024 * 1024;

    protected int $pollTimeout = 3600;


    public function __construct( array $config )
    {
        parent::__construct( $config );
        $this->pollTimeout( $config );
    }


    public function cancel( string $jobId ) : void
    {
        $jobId = $this->jobId( $jobId );

        $response = $this->client()->delete( 'video/generations/' . rawurlencode( $jobId ) );
        $this->validate( $response );
    }


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $request = [
            'model' => $this->modelName( 'alibaba/happy-wan/text-to-video' ),
            'prompt' => $prompt,
        ] + $this->allowed( $options, [
            'aspect_ratio', 'audio', 'callback_url', 'duration_seconds', 'max_cost', 'metadata',
            'negative_prompt', 'output_upload_url', 'resolution', 'seed',
        ] );

        if( is_numeric( $options['duration'] ?? null ) ) {
            $request['duration_seconds'] = (int) round( (float) $options['duration'] );
        }

        if( is_string( $options['aspectRatio'] ?? null ) ) {
            $request['aspect_ratio'] = $options['aspectRatio'];
        }

        $response = $this->client()->post( 'video/generations', [
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => $request + $this->media( $media ),
        ] );
        $this->validate( $response );

        $data = $this->fromJson( $response );
        $id = $data['id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No MartLLM job ID in response' );
        }

        return $this->resume( $id );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), self::RETRY, $this->pollTimeout, $jobId );
    }


    /**
     * Downloads a finished video.
     *
     * The path is built from the job ID instead of using the returned URL, so the API key is
     * only sent to the configured host and API gateways work too.
     *
     * @param string $id Job identifier
     * @param int $index Index of the video in the job results
     * @return Video Downloaded video in a temporary stream
     * @throws FailedException If the video doesn't exist anymore or exceeds the maximum size
     * @throws PrismaException If the download failed for another reason or isn't a video
     */
    protected function download( string $id, int $index ) : Video
    {
        $path = 'media/artifacts/' . rawurlencode( $id ) . '/' . $index;
        [$stream, $type] = $this->fetchFile( $path, max( self::MAX_BYTES, $this->maxResponseSize() ) );
        $type = strtolower( trim( explode( ';', $type )[0] ) );

        // e.g. the login or error page of a gateway
        if( preg_match( '#^(text/|application/(.+\+)?(json|xml)$)#', $type ) ) {
            throw new PrismaException( 'File download returned "' . $type . '" instead of a video' );
        }

        $video = Video::fromStream( $stream, str_starts_with( $type, 'video/' ) ? $type : null );

        // other types are detected from the content, but not all MP4 variants are known, e.g. H.265 and AV1
        try {
            $video->mimeType();
        } catch( PrismaException $e ) {
            $video->setMimeType( 'video/mp4' );
        }

        return $video;
    }


    /**
     * Returns the request fields for the input media.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<string, mixed> Request fields
     */
    protected function media( array $media ) : array
    {
        $fields = [];

        foreach( ['start' => 'image_url', 'end' => 'end_image_url'] as $role => $field )
        {
            if( ( $image = $media[$role] ?? null ) instanceof Image ) {
                $fields[$field] = $image->uri();
            }
        }

        if( $refs = $this->uris( $media['references'] ?? null ) ) {
            $fields['input_images'] = $refs;
        }

        return $fields;
    }


    /**
     * Returns a closure that polls a MartLLM video job.
     *
     * @param string $id Job identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        $videos = [];

        return function( FileResponse $result ) use ( $id, &$videos ) : bool {
            $response = $this->client()->get( 'video/generations/' . rawurlencode( $id ) );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $status = $data['status'] ?? null;

            $result->withMeta( array_diff_key( $data, ['results' => null] ) )->withRetry( $this->retryHeader( $response ) ?: self::RETRY );

            if( in_array( $status, ['canceled', 'expired', 'failed'], true ) ) {
                throw new FailedException( $this->errorMessage( $data ) ?: 'MartLLM video job ' . $status );
            }

            if( $status !== 'succeeded' ) {
                return false;
            }

            /** @var array<string, mixed> $usage */
            $usage = is_array( $data['usage'] ?? null ) ? $data['usage'] : [];
            $cost = $usage['cost_usd'] ?? $data['estimated_cost_usd'] ?? null;

            // succeeded jobs are billed even if downloading the videos fails
            $result->withUsage( is_numeric( $cost ) ? (float) $cost : null, $usage );

            // all videos are downloaded before any is added, so a failed download leaves no partial response
            // and only the missing ones are downloaded by the next poll
            $indexes = array_column( is_array( $data['results'] ?? null ) ? $data['results'] : [], 'artifact_index' );

            foreach( $indexes as $index ) {
                $videos[(int) $index] ??= $this->download( $id, (int) $index );
            }

            if( !$videos ) {
                throw new FailedException( 'MartLLM video job returned no file' );
            }

            foreach( $videos as $video ) {
                $result->add( $video );
            }

            return true;
        };
    }
}
