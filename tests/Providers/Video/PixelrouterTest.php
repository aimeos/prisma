<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixelrouterTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-1', 'status' => 'pending'], [], 202 );
        $this->response( ['id' => 'gen-1', 'status' => 'completed', 'output' => 'https://example.com/lake.mp4'] );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromUrl( 'https://example.com/end.png', 'image/png' ),
        ], ['duration' => 5, 'aspectRatio' => '16:9', 'seed' => 42] );

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'gen-1', $response->jobId() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'video/mp4', $response->first()?->mimeType() );
        $this->assertSame( [
            'type' => 'video', 'model' => 'auto', 'max_cost' => 0.8,
            'prompt' => 'Lake', 'duration' => 5, 'aspect_ratio' => '16:9',
            'first_frame' => 'https://example.com/start.png',
            'last_frame' => 'https://example.com/end.png',
        ], json_decode( (string) $this->requests()[0]->getBody(), true ) );
    }


    public function testImagineEndOnly() : void
    {
        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-2', 'status' => 'pending'], [], 202 );

        $this->provider()->imagine( 'Lake', [
            'end' => Image::fromUrl( 'https://example.com/end.png', 'image/png' ),
        ] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertArrayNotHasKey( 'last_frame', $body );
    }


    public function testPollTimeout() : void
    {
        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'test'] );
        $this->assertSame( 5520, ( fn() => $this->pollTimeout )->call( $this->provider() ) );

        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'test', 'poll_timeout' => 60] );
        $this->assertSame( 60, ( fn() => $this->pollTimeout )->call( $this->provider() ) );
    }
}
