<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixeldojoTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )
            ->response( ['jobId' => 'job_a'], [], 202 );
        $this->response( ['jobId' => 'job_a', 'status' => 'processing'] );

        $job = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [], ['size' => '1024x1536', 'seed' => 7] );
        $this->assertSame( 'job_a', $job->jobId() );
        $this->assertFalse( $job->ready() );

        $request = $this->requests()[0];
        $this->assertSame( 'https://pixeldojo.ai/api/v1/models/p-image/run', (string) $request->getUri() );
        $this->assertSame( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );
        $this->assertNotEmpty( $request->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( ['prompt' => 'Lake', 'seed' => 7, 'aspect_ratio' => '2:3'], json_decode( (string) $request->getBody(), true ) );
    }


    public function testResume() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )->response( [
            'jobId' => 'job_a', 'status' => 'completed', 'creditCost' => 1,
            'output' => ['images' => ['https://example.org/lake.jpg']],
        ] );

        $result = $this->provider()->resume( 'job_a' );
        $this->assertTrue( $result->ready() );
        $this->assertSame( 'https://example.org/lake.jpg', $result->first()?->url() );
        $this->assertSame( 1, $result->meta()['creditCost'] );
        $this->assertArrayNotHasKey( 'output', $result->meta() );

        $request = $this->requests()[0];
        $this->assertSame( 'GET', $request->getMethod() );
        $this->assertSame( '/api/v1/jobs/job_a', $request->getUri()->getPath() );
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


    public function testModel() : void
    {
        $this->prisma( 'image', 'pixeldojo', ['api_key' => 'test'] )->response( ['jobId' => 'job_a'] );
        $this->provider()->model( 'flux-2-pro' )->imagine( 'Lake' );
        $this->assertSame( '/api/v1/models/flux-2-pro/run', $this->requests()[0]->getUri()->getPath() );
    }
}
