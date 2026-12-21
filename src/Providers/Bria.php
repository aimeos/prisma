<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Shared Bria API v2 request handling.
 *
 * Synchronous requests return the result in the response. Asynchronous requests
 * return a request ID which is polled until the result is ready.
 */
abstract class Bria extends Base implements Resume
{
    /** Class of the generated files */
    protected const FILE = File::class;

    /** Maximum size of the downloaded output files in bytes */
    protected const MAX_BYTES = 64 * 1024 * 1024;

    /** Key of the file URL in the result */
    protected const RESULT = '';

    /** Polling interval in seconds */
    protected const RETRY = 5;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'api_token', $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://engine.prod.bria-api.com/v2/' ) );

        $this->pollTimeout( $config );
    }


    /**
     * Continues polling an asynchronous request.
     *
     * @param string $jobId Bria request ID returned by jobId()
     * @return FileResponse Asynchronous file response
     */
    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), static::RETRY, $this->pollTimeout, $jobId )->withMaxSize( static::MAX_BYTES );
    }


    /**
     * Returns the meta data of a Bria response.
     *
     * @param array<string, mixed> $data Decoded response data
     * @return array<string, mixed> Response fields and result fields except the file URL
     */
    protected function meta( array $data ) : array
    {
        $result = is_array( $data['result'] ?? null ) ? $data['result'] : [];

        return array_diff_key( $data, ['result' => null] ) + array_diff_key( $result, [static::RESULT => null] );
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
                $result->addUrl( $this->result( $data ), static::FILE );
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
     * @return FileResponse File response
     */
    protected function request( string $path, array $input, bool $sync = true ) : FileResponse
    {
        $response = $this->client()->post( $path, ['json' => $input + ( $sync ? ['sync' => true] : [] )] );
        $this->validate( $response );

        $data = $this->fromJson( $response );

        if( isset( $data['result'] ) ) {
            return $this->fileResponse()->withMaxSize( static::MAX_BYTES )
                ->addUrl( $this->result( $data ), static::FILE )->withMeta( $this->meta( $data ) );
        }

        // Bria may still accept synchronous requests as asynchronous ones
        $id = $data['request_id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No Bria request ID in response' );
        }

        return $this->resume( $id );
    }


    /**
     * Returns the file URL of a completed request.
     *
     * @param array<string, mixed> $data Decoded response data
     * @return string File URL
     * @throws FailedException If the response contains no file URL
     */
    protected function result( array $data ) : string
    {
        $url = is_array( $data['result'] ?? null ) ? ( $data['result'][static::RESULT] ?? null ) : null;

        if( !is_string( $url ) || $url === '' ) {
            throw new FailedException( 'No file URL in Bria response' );
        }

        return $url;
    }
}
