<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;
use Psr\Http\Message\ResponseInterface;


/**
 * Shared Pixel Router generation handling.
 *
 * Generations are asynchronous: submitting returns a generation ID which is
 * polled until the signed output URL is ready. Each job is capped by the
 * "max_cost" option in USD. Input files must be public HTTPS URLs
 * because the API fetches them while the generation runs.
 */
abstract class Pixelrouter extends Base implements Resume
{
    /** Generation type, e.g. "image" or "video" */
    protected const TYPE = '';

    /** Class of the generated files */
    protected const FILE = File::class;

    /** Mime type of the generated files, NULL to detect it from the content */
    protected const MIME = null;

    /** Default maximum cost per job in USD */
    protected const LIMIT = 0.10;

    /** Maximum size of the downloaded output files in bytes */
    protected const MAX_BYTES = 64 * 1024 * 1024;

    /** Polling interval in seconds */
    protected const RETRY = 5;

    protected int $pollTimeout = 1800;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://pixelrouter.ai/v1/' ) );

        $this->pollTimeout( $config );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), static::RETRY, $this->pollTimeout, $jobId )->withMaxSize( static::MAX_BYTES );
    }


    /**
     * Returns a closure that polls a Pixel Router generation.
     *
     * @param string $id Generation identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'generations/' . rawurlencode( $id ) );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            $result->withMeta( array_diff_key( $data, ['output' => null] ) )->withRetry( $this->wait( $response ) );

            if( ( $data['status'] ?? null ) === 'failed' ) {
                throw new FailedException( $this->errorMessage( $data ) ?: 'Pixel Router generation failed' );
            }

            if( ( $data['status'] ?? null ) !== 'completed' ) {
                return false;
            }

            if( !is_string( $data['output'] ?? null ) || $data['output'] === '' ) {
                throw new FailedException( 'Pixel Router generation returned no file' );
            }

            $result->addUrl( $data['output'], static::FILE, static::MIME );
            return true;
        };
    }


    /**
     * Submits a Pixel Router generation.
     *
     * @param array<string, mixed> $input Generation fields
     * @return FileResponse Deferred file response
     */
    protected function submit( array $input ) : FileResponse
    {
        $response = $this->client()->post( 'generations', [
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => ['type' => static::TYPE, 'model' => $this->modelName( 'auto' )] + $input + ['max_cost' => static::LIMIT],
        ] );
        $this->validate( $response );

        $data = $this->fromJson( $response );
        $id = $data['id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No Pixel Router generation ID in response' );
        }

        return $this->resume( $id )->withRetry( $this->wait( $response ) );
    }


    /**
     * Returns the public HTTPS URL of an input file.
     *
     * @param File $file Input file
     * @return string Public HTTPS URL of the file
     * @throws BadRequestException If the file has no public HTTPS URL
     */
    protected function url( File $file ) : string
    {
        $url = $file->url();

        if( !is_string( $url ) || !str_starts_with( $url, 'https://' ) ) {
            throw new BadRequestException( 'Pixel Router input files must be public HTTPS URLs' );
        }

        return $url;
    }


    /**
     * Returns the seconds to wait before polling again.
     *
     * @param ResponseInterface $response Response with an optional Retry-After header
     * @return int Retry-After seconds or the default polling interval
     */
    protected function wait( ResponseInterface $response ) : int
    {
        return (int) $response->getHeaderLine( 'Retry-After' ) ?: static::RETRY;
    }
}
