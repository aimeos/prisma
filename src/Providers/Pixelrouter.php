<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;


/** Shared, resumable Pixel Router generation jobs. */
abstract class Pixelrouter extends Base implements Resume
{
    protected const TYPE = '';
    protected const FILE = File::class;
    protected const LIMIT = 0.10;
    private float $limit;


    public function __construct( array $config )
    {
        $key = $this->config( $config, 'api_key' );
        $limit = $config['max_cost'] ?? static::LIMIT;

        if( !str_starts_with( $key, 'pr_live_' ) || !is_numeric( $limit ) || !is_finite( (float) $limit ) || $limit <= 0 ) {
            throw new PrismaException( 'A live Pixel Router key and positive max_cost are required' );
        }

        $this->limit = (float) $limit;
        $this->header( 'Authorization', 'Bearer ' . $key );
        $this->baseUrl( 'https://pixelrouter.ai/v1/' );
        $this->pollTimeout( $config + ['poll_timeout' => static::TYPE === 'video' ? 5520 : 1800] );
    }


    public function resume( string $jobId ) : FileResponse
    {
        if( !preg_match( '/^live_[0-9a-f-]{36}$/D', $jobId ) ) {
            throw new BadRequestException( 'Invalid Pixel Router job ID' );
        }

        $poll = function( FileResponse $result ) use ( $jobId ) : bool {
            $response = $this->client()->get( 'generations/' . $jobId, ['allow_redirects' => false] );
            $this->validate( $response );
            $data = $this->fromJson( $response );

            if( ( $data['id'] ?? null ) !== $jobId || ( $data['sandbox'] ?? null ) !== false ) {
                throw new FailedException( 'Unexpected Pixel Router receipt' );
            }

            $status = $data['status'] ?? null;
            $result->withMeta( array_intersect_key( $data, array_flip( ['status', 'model', 'cost_usd'] ) ) );

            if( in_array( $status, ['pending', 'unknown'], true ) ) {
                return false;
            }

            $url = $data['output'] ?? null;
            $cost = $data['cost_usd'] ?? null;

            if( $status !== 'completed' || ( $data['type'] ?? null ) !== static::TYPE
                || !is_string( $url ) || !str_starts_with( $url, 'https://' )
                || !is_numeric( $cost ) || $cost < 0 || $cost > $this->limit ) {
                throw new FailedException( 'Failed or invalid Pixel Router job ' . $jobId );
            }

            $result->addUrl( $url, static::FILE );
            return true;
        };

        return $this->asyncResponse( $poll, 5, $this->pollTimeout, $jobId )->withMaxSize( 64 * 1024 * 1024 );
    }


    /** @param array<string, mixed> $input */
    protected function submit( array $input ) : FileResponse
    {
        $response = $this->client()->post( 'generations', [
            'allow_redirects' => false,
            'headers' => ['Idempotency-Key' => bin2hex( random_bytes( 16 ) )],
            'json' => [
                'type' => static::TYPE, 'model' => $this->modelName( 'auto' ), 'max_cost' => $this->limit,
            ] + $input,
        ] );
        $this->validate( $response );
        $id = $this->fromJson( $response )['id'] ?? null;

        if( !is_string( $id ) ) {
            throw new FailedException( 'Missing Pixel Router job ID' );
        }

        return $this->resume( $id );
    }


    protected function url( File $file ) : string
    {
        $url = $file->url();

        if( !is_string( $url ) || !str_starts_with( $url, 'https://' ) ) {
            throw new BadRequestException( 'Pixel Router input files require public HTTPS URLs' );
        }

        return $url;
    }
}
