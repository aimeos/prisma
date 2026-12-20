<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixeldojoTest extends TestCase
{
    use MakesPrismaRequests;


    public function testGenerateAndResume() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )
            ->response( ['jobId' => 'job_a'], ['Retry-After' => '8'], 202 );
        $this->response( ['jobId' => 'job_a', 'status' => 'processing'] );
        $this->response( [
            'jobId' => 'job_a', 'status' => 'completed', 'creditCost' => 1,
            'output' => ['images' => ['https://example.org/lake.jpg']],
        ] );

        $provider = $this->provider()->ensure( 'imagine' );
        $job = $provider->imagine( 'Lake', [], ['size' => '1920x1080'] );
        $this->assertSame( 'job_a', $job->jobId() );
        $this->assertSame( 8, $job->retryAfter() );
        $this->assertFalse( $job->ready() );
        $result = $provider->resume( 'job_a' );
        $this->assertTrue( $result->ready() );
        $this->assertSame( 'https://example.org/lake.jpg', $result->first()?->url() );
        $this->assertSame( 1, $result->meta()['creditCost'] );
        $this->assertArrayNotHasKey( 'output', $result->meta() );

        $requests = $this->requests();
        $this->assertCount( 3, $requests );
        $this->assertSame( 'https://pixeldojo.ai/api/v1/models/p-image/run', (string) $requests[0]->getUri() );
        $this->assertSame( 'Bearer test', $requests[0]->getHeaderLine( 'Authorization' ) );
        $this->assertNotEmpty( $requests[0]->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( ['prompt' => 'Lake', 'aspect_ratio' => '16:9'], json_decode( (string) $requests[0]->getBody(), true ) );

        foreach( array_slice( $requests, 1 ) as $request ) {
            $this->assertSame( 'GET', $request->getMethod() );
            $this->assertSame( '/api/v1/jobs/job_a', $request->getUri()->getPath() );
        }
    }


    public function testEdit() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )->response( ['jobId' => 'job_a'] );
        $image = Image::fromUrl( 'https://example.org/a.png', 'image/png' );
        $this->provider()->imagine( 'Make it blue', [$image] );
        $request = $this->requests()[0];
        $this->assertSame( '/api/v1/models/p-image-edit/run', $request->getUri()->getPath() );
        $this->assertSame( [$image->url()], json_decode( (string) $request->getBody(), true )['images'] );
    }


    public function testTooManyReferences() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] );
        $this->expectException( BadRequestException::class );
        $this->provider()->imagine( 'Lake', array_fill( 0, 6, Image::fromUrl( 'https://example.org/a.png', 'image/png' ) ) );
    }


    public function testMismatchedJob() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )
            ->response( ['jobId' => 'job_b', 'status' => 'completed', 'output' => ['images' => ['https://example.org/a.png']]] );
        $this->expectException( FailedException::class );
        $this->provider()->resume( 'job_a' )->ready();
    }
}
