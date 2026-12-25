<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Contracts\Cancel;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\NotFoundException;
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
 * options are passed through. Finished videos are downloaded with the API key, which is
 * only sent to the configured API host.
 */
class Martllm extends Base implements Cancel, Imagine, Resume
{
    /** Polling interval in seconds */
    private const RETRY = 5;

    /** Statuses of finished jobs that produced no video */
    private const FAILED = ['failed', 'canceled', 'expired'];

    /** MartLLM job IDs are UUIDs */
    private const JOB_ID = '#^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$#Di';

    protected int $pollTimeout = 3600;


    public function __construct( array $config )
    {
        parent::__construct( $config );
        $this->pollTimeout( $config );
    }


    public function cancel( string $jobId ) : void
    {
        $response = $this->client()->delete( 'video/generations/' . $this->validJobId( $jobId ) );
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

        if( ( $start = $media['start'] ?? null ) instanceof Image ) {
            $request['image_url'] = $start->uri();
        }

        if( ( $end = $media['end'] ?? null ) instanceof Image ) {
            $request['end_image_url'] = $end->uri();
        }

        $refs = $this->uris( array_filter(
            is_array( $media['references'] ?? null ) ? $media['references'] : [],
            fn( mixed $file ) : bool => $file instanceof Image
        ) );

        if( $refs ) {
            $request['input_images'] = $refs;
        }

        $response = $this->client()->post( 'video/generations', [
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => $request,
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
        $jobId = $this->validJobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), self::RETRY, $this->pollTimeout, $jobId );
    }


    /**
     * Downloads a finished video from the API host.
     *
     * Videos there need the API key. Other URLs, e.g. of an "output_upload_url" upload,
     * are left to the file response, which fetches them without credentials.
     *
     * @param string $url Video URL
     * @return Video|null Downloaded video or NULL if the URL isn't one of the API host
     * @throws FailedException If the video doesn't exist anymore or exceeds the maximum response size
     */
    protected function download( string $url ) : ?Video
    {
        if( !$this->trusted( $url ) ) {
            return null;
        }

        $response = $this->client()->get( $url, ['stream' => true, 'allow_redirects' => false] );

        // expired and oversized files won't change, so the job fails instead of being polled again
        try {
            $this->validate( $response );
        } catch( NotFoundException $e ) {
            throw new FailedException( $e->getMessage() );
        }

        try {
            $binary = $this->readBody( $response );
        } catch( PrismaException $e ) {
            throw new FailedException( $e->getMessage() );
        }

        $mime = strtolower( trim( explode( ';', $response->getHeaderLine( 'Content-Type' ) )[0] ) );

        return Video::fromBinary( $binary, str_starts_with( $mime, 'video/' ) ? $mime : 'video/mp4' );
    }


    /**
     * Returns the job ID if it is a MartLLM job ID.
     *
     * The ID is passed back by callers and sent with the API key, so only UUIDs are
     * accepted and no slashes, queries or dot segments reach other endpoints.
     *
     * @param string $jobId Job ID returned by imagine()
     * @return string Validated job ID
     * @throws BadRequestException If the job ID isn't a MartLLM job ID
     */
    protected function validJobId( string $jobId ) : string
    {
        if( !preg_match( self::JOB_ID, $jobId ) ) {
            throw new BadRequestException( 'Invalid MartLLM job ID' );
        }

        return $jobId;
    }


    /**
     * Returns a closure that polls a MartLLM video job.
     *
     * @param string $id Job identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'video/generations/' . $id );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $status = $data['status'] ?? null;

            $result->withMeta( array_diff_key( $data, ['results' => null] ) )->withRetry( $this->retryHeader( $response ) ?: self::RETRY );

            if( in_array( $status, self::FAILED, true ) ) {
                throw new FailedException( $this->errorMessage( $data ) ?: 'MartLLM video job ' . $status );
            }

            if( in_array( $status, ['queued', 'running'], true ) ) {
                return false;
            }

            if( $status !== 'succeeded' ) {
                throw new PrismaException( 'Unknown MartLLM video status' );
            }

            $results = is_array( $data['results'] ?? null ) ? $data['results'] : [];
            $urls = array_filter( array_map( fn( $item ) => is_array( $item ) ? $item['url'] ?? null : null, $results ),
                fn( $url ) => is_string( $url ) && $url !== '' );

            if( !$urls ) {
                throw new FailedException( 'MartLLM video job returned no file' );
            }

            // all videos are downloaded before any is added, so a failed download leaves no partial response
            $files = [];

            foreach( $urls as $url ) {
                $files[$url] = $this->download( $url );
            }

            foreach( $files as $url => $file )
            {
                if( $file ) {
                    $result->add( $file );
                } else {
                    $result->addUrl( $url, Video::class, 'video/mp4' );
                }
            }

            $usage = is_array( $data['usage'] ?? null ) ? $data['usage'] : [];
            $cost = $usage['cost_usd'] ?? null;

            $result->withUsage( is_numeric( $cost ) ? (float) $cost : null, $usage );
            return true;
        };
    }
}
