<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * PixelDojo accepts one credit-billed model run and returns a resumable job ID.
 */
abstract class Pixeldojo extends Base implements Resume
{
    protected const FILE = File::class;
    protected const MIME = null;
    protected const MAX_BYTES = 64 * 1024 * 1024;
    protected const RETRY = 5;

    protected int $pollTimeout = 1800;


    public function __construct( array $config )
    {
        $key = trim( $this->config( $config, 'api_key' ) );

        if( $key === '' ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $key );
        $this->baseUrl( $this->config( $config, 'url', 'https://pixeldojo.ai/api/v1/' ) );
        $this->pollTimeout( $config );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $id = $this->jobId( $jobId );

        $poll = function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'jobs/' . rawurlencode( $id ) );
            $this->validate( $response );
            $data = $this->fromJson( $response );

            if( ( $data['jobId'] ?? null ) !== $id ) {
                throw new FailedException( 'Unexpected PixelDojo job ID' );
            }

            $result->withMeta( array_intersect_key( $data, array_flip( ['status', 'creditCost', 'refunded', 'apiId'] ) ) )
                ->withRetry( $this->retryHeader( $response ) ?: static::RETRY );

            $status = $data['status'] ?? null;

            if( in_array( $status, ['pending', 'queued', 'processing', 'running'], true ) ) {
                return false;
            }

            if( $status !== 'completed' ) {
                throw new FailedException( $this->errorMessage( $data ) ?: 'PixelDojo generation failed' );
            }

            $output = $data['output'] ?? [];
            $urls = is_array( $output ) ? $this->urls( $output ) : [];

            if( !$urls ) {
                throw new FailedException( 'PixelDojo job returned no files' );
            }

            foreach( $urls as $url ) {
                if( !is_string( $url ) || !str_starts_with( $url, 'https://' ) || !parse_url( $url, PHP_URL_HOST ) ) {
                    throw new FailedException( 'Invalid PixelDojo result URL' );
                }
            }

            foreach( $urls as $url ) {
                $result->addUrl( $url, static::FILE, static::MIME );
            }

            return true;
        };

        return $this->asyncResponse( $poll, static::RETRY, $this->pollTimeout, $id )->withMaxSize( static::MAX_BYTES );
    }


    /** @param array<string,mixed> $input */
    protected function submit( string $model, array $input ) : FileResponse
    {
        if( $this->modelName( $model ) !== $model ) {
            throw new BadRequestException( 'Expected PixelDojo model ' . $model . ' for these inputs' );
        }

        $response = $this->client()->post( 'models/' . $model . '/run', [
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => $input,
        ] );
        $this->validate( $response );
        $data = $this->fromJson( $response );
        $id = $data['jobId'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No PixelDojo job ID in response' );
        }

        return $this->resume( $id )->withRetry( $this->retryHeader( $response ) ?: static::RETRY );
    }


    protected function url( File $file ) : string
    {
        $url = $file->url();

        if( !is_string( $url ) || !str_starts_with( $url, 'https://' ) || !parse_url( $url, PHP_URL_HOST ) ) {
            throw new BadRequestException( 'PixelDojo input files must have public HTTPS URLs' );
        }

        return $url;
    }


    /**
     * @param array<mixed> $output
     * @return array<mixed>
     */
    abstract protected function urls( array $output ) : array;
}
