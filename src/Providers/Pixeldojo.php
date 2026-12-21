<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Shared PixelDojo generation handling.
 *
 * Model runs are asynchronous and billed in PixelDojo credits: submitting returns
 * a job ID which is polled until the output URLs are ready. Input files must be
 * public HTTPS URLs because the API fetches them while the job runs.
 */
abstract class Pixeldojo extends Base implements Resume
{
    /** Output field in the job response, e.g. "images" or "video" */
    protected const OUTPUT = '';

    /** Class of the generated files */
    protected const FILE = File::class;

    /** Mime type of the generated files, NULL to detect it from the content */
    protected const MIME = null;

    /** Maximum size of the downloaded output files in bytes */
    protected const MAX_BYTES = 64 * 1024 * 1024;

    /** Polling interval in seconds */
    protected const RETRY = 5;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://pixeldojo.ai/api/v1/' ) );

        $this->pollTimeout( $config );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), static::RETRY, $this->pollTimeout, $jobId )->withMaxSize( static::MAX_BYTES );
    }


    /**
     * Returns a closure that polls a PixelDojo job.
     *
     * @param string $id Job identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'jobs/' . rawurlencode( $id ) );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $status = $data['status'] ?? null;

            $result->withMeta( array_diff_key( $data, ['output' => null] ) );

            if( $status === 'failed' ) {
                throw new FailedException( $this->errorMessage( $data ) ?: 'PixelDojo generation failed' );
            }

            if( $status !== 'completed' ) {
                return false;
            }

            foreach( (array) ( $data['output'][static::OUTPUT] ?? [] ) as $url )
            {
                if( is_string( $url ) && $url !== '' ) {
                    $result->addUrl( $url, static::FILE, static::MIME );
                }
            }

            if( $result->empty() ) {
                throw new FailedException( 'PixelDojo job returned no files' );
            }

            return true;
        };
    }


    /**
     * Submits a PixelDojo model run.
     *
     * @param string $model Model identifier from the PixelDojo catalog
     * @param array<string, mixed> $input Model input fields
     * @return FileResponse Deferred file response
     */
    protected function submit( string $model, array $input ) : FileResponse
    {
        $response = $this->client()->post( 'models/' . rawurlencode( $model ) . '/run', [
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => $input,
        ] );
        $this->validate( $response );

        $data = $this->fromJson( $response );
        $id = $data['jobId'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No PixelDojo job ID in response' );
        }

        return $this->resume( $id );
    }
}
