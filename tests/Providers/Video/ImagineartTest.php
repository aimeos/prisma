<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class ImagineartTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['status' => 'success', 'data' => ['id' => 'gen-1', 'status' => 'pending']], [], 202 );
        $this->response( ['status' => 'success', 'data' => [
            'id' => 'gen-1', 'status' => 'completed', 'model' => 'seedance-2.5',
            'videos' => [['url' => 'https://example.com/boat.mp4?sig=abc']],
        ]] );

        $response = $this->provider()->ensure( 'imagine' )->imagine(
            'A paper boat crossing a rain-filled city street', [], [
                'duration' => 5,
                'aspectRatio' => '16:9',
                'resolution' => '720P',
                'audio' => true,
                'seed' => 42,
            ]
        );

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'gen-1', $response->jobId() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'https://example.com/boat.mp4?sig=abc', $response->first()?->url() );
        $this->assertSame( 'video/mp4', $response->first()?->mimeType() );

        $requests = $this->requests();
        $this->assertSame( 'https://api.imagine.art/v1/video/generate', (string) $requests[0]->getUri() );
        $this->assertSame( 'Bearer test', $requests[0]->getHeaderLine( 'Authorization' ) );
        $this->assertSame( [
            'model' => 'seedance-2.5',
            'input' => [
                'prompt' => 'A paper boat crossing a rain-filled city street',
                'duration' => 5,
                'resolution' => '720P',
                'aspect_ratio' => '16:9',
                'generate_audio' => true,
            ],
        ], json_decode( (string) $requests[0]->getBody(), true ) );
        $this->assertSame(
            'https://api.imagine.art/v1/generations/gen-1/status',
            (string) $requests[1]->getUri()
        );
    }


    public function testImagineFrames() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-2', 'status' => 'pending']], [], 202 );

        $this->provider()->imagine( 'A fox runs', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromUrl( 'https://example.com/end.png', 'image/png' ),
        ] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'seedance-2.5-frames', $body['model'] );
        $this->assertSame( 'https://example.com/start.png', $body['input']['image_url'] );
        $this->assertSame( 'https://example.com/end.png', $body['input']['end_image_url'] );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-3', 'status' => 'pending']], [], 202 );

        $this->provider()->imagine( 'A fox runs', [
            'references' => [
                Image::fromUrl( 'https://example.com/fox.png', 'image/png' ),
                Audio::fromUrl( 'https://example.com/voice.mp3', 'audio/mpeg' ),
                Video::fromUrl( 'https://example.com/clip.mp4', 'video/mp4' ),
            ],
        ] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'seedance-2.5-references', $body['model'] );
        $this->assertSame( ['https://example.com/fox.png'], $body['input']['reference_image_urls'] );
        $this->assertSame( ['https://example.com/voice.mp3'], $body['input']['reference_audio_urls'] );
    }


    public function testImagineModel() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-4', 'status' => 'pending']], [], 202 );

        $this->provider()->model( 'kling-4.0' )
            ->imagine( 'A fox runs', [], ['duration' => '5', 'resolution' => '1080p'] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'kling-4.0', $body['model'] );
        $this->assertSame( '5', $body['input']['duration'] );
    }


    public function testImagineMediaOptions() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-6', 'status' => 'pending']], [], 202 );

        $this->provider()->imagine( 'A fox runs', [], [
            'image_url' => 'http://internal/start.png',
            'reference_image_urls' => ['http://internal/fox.png'],
        ] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'seedance-2.5', $body['model'] );
        $this->assertSame( ['prompt' => 'A fox runs'], $body['input'] );
    }


    public function testResume() : void
    {
        $this->prisma( 'video', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => [
                'id' => 'gen-5', 'status' => 'completed',
                'videos' => [['url' => 'https://example.com/boat.mp4']],
            ]] );

        $response = $this->provider()->ensure( 'resume' )->resume( 'gen-5' );

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'gen-5', $response->jobId() );
    }
}
