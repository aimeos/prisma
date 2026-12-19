<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Shared ImagineArt generation handling.
 *
 * Generations are asynchronous: submitting returns a generation ID which is
 * polled until the signed output URLs are ready. Input files must be public
 * HTTPS URLs because the API fetches them while the generation runs.
 */
abstract class Imagineart extends Base implements Resume
{
    /** Generation type in the submit URL, e.g. "image" or "video" */
    protected const TYPE = '';

    /** Output list in the status response, e.g. "images" or "videos" */
    protected const OUTPUT = '';

    /** Class of the generated files */
    protected const FILE = File::class;

    /** Mime type of the generated files, NULL to detect it from the content (output URLs have no extension) */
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
        $this->baseUrl( $this->config( $config, 'url', 'https://api.imagine.art' ) );

        $this->pollTimeout( $config );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), static::RETRY, $this->pollTimeout, $jobId )->withMaxSize( static::MAX_BYTES );
    }


    /**
     * Adds the output files of a completed generation to the response.
     *
     * @param array<string, mixed> $generation Generation status data
     * @param FileResponse $result File response to add the files to
     * @return void
     */
    protected function files( array $generation, FileResponse $result ) : void
    {
        foreach( is_array( $generation[static::OUTPUT] ?? null ) ? $generation[static::OUTPUT] : [] as $output )
        {
            if( is_array( $output ) && is_string( $output['url'] ?? null ) && $output['url'] !== '' ) {
                $result->addUrl( $output['url'], static::FILE, static::MIME );
            }
        }
    }


    /**
     * Returns a closure that polls an ImagineArt generation.
     *
     * @param string $id Generation identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'v1/generations/' . rawurlencode( $id ) . '/status' );
            $this->validate( $response );

            $data = $this->fromJson( $response );
            /** @var array<string, mixed> $generation */
            $generation = is_array( $data['data'] ?? null ) ? $data['data'] : [];
            $result->withMeta( array_diff_key( $generation, [static::OUTPUT => null] ) );

            if( ( $generation['status'] ?? null ) === 'failed' ) {
                throw new FailedException( $this->errorMessage( $generation ) ?: 'ImagineArt generation failed' );
            }

            if( ( $generation['status'] ?? null ) !== 'completed' ) {
                return false;
            }

            $this->files( $generation, $result );

            if( $result->empty() ) {
                throw new FailedException( 'ImagineArt generation returned no files' );
            }

            return true;
        };
    }


    /**
     * Submits an ImagineArt generation.
     *
     * @param string $model Model identifier from the ImagineArt catalog
     * @param array<string, mixed> $input Model input fields
     * @return FileResponse Deferred file response
     */
    protected function submit( string $model, array $input ) : FileResponse
    {
        $response = $this->client()->post( 'v1/' . static::TYPE . '/generate', [
            'json' => ['model' => $model, 'input' => $input],
        ] );
        $this->validate( $response );

        $data = $this->fromJson( $response );
        $id = $data['data']['id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( $this->errorMessage( $data ) ?: 'No ImagineArt generation ID in response' );
        }

        return $this->resume( $id );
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
            throw new BadRequestException( 'ImagineArt input files must be public HTTPS URLs' );
        }

        return $url;
    }


    /**
     * Returns the public HTTPS URLs of the input files.
     *
     * @param array<mixed, File> $files Input files
     * @return array<int, string> Public HTTPS URLs of the files
     */
    protected function urls( array $files ) : array
    {
        return array_values( array_map( $this->url(...), $files ) );
    }
}
