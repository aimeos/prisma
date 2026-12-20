<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixeldojoTest extends TestCase
{
    use MakesPrismaRequests;


    public function testFrames() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )->response( ['jobId' => 'job_a'] );
        $this->response( [
            'jobId' => 'job_a', 'status' => 'completed',
            'output' => ['video' => 'https://example.org/clip.mp4'],
        ] );

        $response = $this->provider()->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.org/a.jpg', 'image/jpeg' ),
            'end' => Image::fromUrl( 'https://example.org/b.jpg', 'image/jpeg' ),
        ], ['aspectRatio' => '16:9', 'duration' => 5] );

        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'https://example.org/clip.mp4', $response->first()?->url() );
        $request = $this->requests()[0];
        $this->assertSame( '/api/v1/models/p-video/run', $request->getUri()->getPath() );
        $this->assertSame( [
            'prompt' => 'Lake', 'duration' => 5, 'aspect_ratio' => '16:9',
            'image' => 'https://example.org/a.jpg', 'last_frame_image' => 'https://example.org/b.jpg',
        ], json_decode( (string) $request->getBody(), true ) );
    }


    public function testMissingStartFrame() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] );
        $this->expectException( BadRequestException::class );
        $this->provider()->imagine( 'Lake', ['end' => Image::fromUrl( 'https://example.org/b.jpg', 'image/jpeg' )] );
    }


    public function testFailedJob() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )
            ->response( ['jobId' => 'job_a', 'status' => 'failed', 'error' => 'Failed'] );
        $this->expectException( FailedException::class );
        $this->provider()->resume( 'job_a' )->ready();
    }


    public function testMissingVideo() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )
            ->response( ['jobId' => 'job_a', 'status' => 'completed', 'output' => []] );
        $this->expectException( FailedException::class );
        $this->provider()->resume( 'job_a' )->ready();
    }
}
