<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Audio;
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

        $this->provider()->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.org/a.jpg', 'image/jpeg' ),
            'end' => Image::fromUrl( 'https://example.org/b.jpg', 'image/jpeg' ),
        ], ['aspectRatio' => '16:9', 'duration' => 5] );

        $request = $this->requests()[0];
        $this->assertSame( '/api/v1/models/p-video/run', $request->getUri()->getPath() );
        $this->assertSame( [
            'prompt' => 'Lake', 'duration' => 5, 'aspect_ratio' => '16:9',
            'image' => 'https://example.org/a.jpg', 'last_frame_image' => 'https://example.org/b.jpg',
        ], json_decode( (string) $request->getBody(), true ) );
    }


    public function testResume() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )->response( [
            'jobId' => 'job_a', 'status' => 'completed',
            'output' => ['video' => 'https://example.org/clip.mp4'],
        ] );

        $response = $this->provider()->resume( 'job_a' );
        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'https://example.org/clip.mp4', $response->first()?->url() );
    }


    public function testAudio() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )->response( ['jobId' => 'job_a'] );

        $this->provider()->imagine( 'Lake', [
            'references' => [
                Image::fromUrl( 'https://example.org/a.jpg', 'image/jpeg' ),
                Audio::fromUrl( 'https://example.org/a.mp3', 'audio/mpeg' ),
            ],
        ], ['seed' => 7, 'save_audio' => false, 'unknown' => 1] );

        $this->assertSame( [
            'prompt' => 'Lake', 'seed' => 7, 'save_audio' => false, 'audio' => 'https://example.org/a.mp3',
        ], json_decode( (string) $this->requests()[0]->getBody(), true ) );
    }


    public function testEndOnly() : void
    {
        $this->prisma( 'video', 'pixeldojo', ['api_key' => 'test'] )->response( ['jobId' => 'job_a'] );
        $this->provider()->imagine( 'Lake', ['end' => Image::fromUrl( 'https://example.org/b.jpg', 'image/jpeg' )] );
        $this->assertSame( ['prompt' => 'Lake'], json_decode( (string) $this->requests()[0]->getBody(), true ) );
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
