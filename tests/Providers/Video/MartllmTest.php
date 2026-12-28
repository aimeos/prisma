<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MartllmTest extends TestCase
{
    use MakesPrismaRequests;

    // file headers the mime type is detected from
    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
    private const WEBM = "\x1a\x45\xdf\xa3\x87\x42\x82\x84webm";


    public function testImagine() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'queued'], [], 202 );
        $this->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'running', 'progress' => 0.5], [], 202 );
        $this->response( [
            'id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'succeeded', 'usage' => ['cost_usd' => 0.149],
            'results' => [['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000001/0']],
        ] );
        $this->response( self::MP4 );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromBinary( 'END', 'image/png' ),
        ], ['duration' => 5.4, 'aspectRatio' => '16:9', 'audio' => true, 'resolution' => '480p', 'fps' => 24] );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 0.5, $response->meta()['progress'] );
        $this->assertSame( 10, $response->retryAfter() );
        $this->assertTrue( $response->ready() );
        $this->assertSame( '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', $response->jobId() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( self::MP4, $response->binary() );
        $this->assertSame( 'video/mp4', $response->mimeType() );
        $this->assertSame( 0.149, $response->usage()->used() );

        $requests = $this->requests();
        $this->assertSame( 'https://api.martllm.com/v1/video/generations', (string) $requests[0]->getUri() );
        $this->assertNotEmpty( $requests[0]->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( [
            'model' => 'alibaba/happy-wan/text-to-video', 'prompt' => 'Lake',
            'audio' => true, 'resolution' => '480p', 'duration_seconds' => 5, 'aspect_ratio' => '16:9',
            'image_url' => 'https://example.com/start.png',
            'end_image_url' => 'data:image/png;base64,' . base64_encode( 'END' ),
        ], json_decode( (string) $requests[0]->getBody(), true ) );
        $this->assertSame( 'https://api.martllm.com/v1/video/generations/0b1f7c2e-4d3a-4e5b-9c6d-000000000001', (string) $requests[1]->getUri() );
        $this->assertSame( 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000001/0', (string) $requests[3]->getUri() );
        $this->assertSame( 'Bearer test', $requests[3]->getHeaderLine( 'Authorization' ) );
        $this->assertNotNull( $this->requested( fn( $request, $options ) => str_contains( (string) $request->getUri(), '/media/artifacts/' )
            && ( $options['allow_redirects'] ?? null ) === false ) );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000002', 'status' => 'queued'], [], 202 );

        $this->provider()->model( 'kling/kling-o1' )->imagine( 'Lake', [
            'references' => [Video::fromUrl( 'https://example.com/clip.mp4' ), Image::fromUrl( 'https://example.com/ref.png' )],
        ] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'kling/kling-o1', $body['model'] );
        $this->assertSame( ['https://example.com/ref.png'], $body['input_images'] );
        $this->assertArrayNotHasKey( 'image_url', $body );
    }


    public function testResumeCustomUrl() : void
    {
        $id = '0b1f7c2e-4d3a-4e5b-9c6d-000000000003';

        $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'url' => 'https://gateway.example.com/martllm/v1'] )
            ->response( ['id' => $id, 'status' => 'succeeded', 'results' => [
                ['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/' . $id . '/0'],
                ['artifact_index' => 1, 'url' => 'https://api.martllm.com/v1/media/artifacts/' . $id . '/1'],
            ]] );
        $this->response( self::MP4 );
        $this->response( self::WEBM );

        $response = $this->provider()->resume( $id );

        $this->assertTrue( $response->ready() );
        $this->assertSame( [self::MP4, self::WEBM], array_map( fn( $file ) => $file->binary(), $response->files() ) );
        $this->assertSame( ['video/mp4', 'video/webm'], array_map( fn( $file ) => $file->mimeType(), $response->files() ) );

        // the API key is only sent to the configured host
        $requests = $this->requests();
        $this->assertCount( 3, $requests );
        $this->assertSame( 'https://gateway.example.com/martllm/v1/media/artifacts/' . $id . '/0', (string) $requests[1]->getUri() );
        $this->assertSame( 'https://gateway.example.com/martllm/v1/media/artifacts/' . $id . '/1', (string) $requests[2]->getUri() );
    }


    public function testResumeIncompleteFile() : void
    {
        $job = ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]];
        $headers = ['Content-Type' => 'video/mp4', 'Content-Length' => (string) strlen( self::MP4 )];

        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( $job );
        $this->response( substr( self::MP4, 0, -1 ), $headers );
        $this->response( $job );
        $this->response( self::MP4, $headers );

        try {
            $this->provider()->resume( 'job' )->ready();
            $this->fail( 'No exception for an incomplete video' );
        } catch( PrismaException $e ) {
            // the job hasn't failed, so the video can be downloaded again
            $this->assertNotInstanceOf( FailedException::class, $e );
            $this->assertSame( 'File download is incomplete', $e->getMessage() );
        }

        $this->assertSame( self::MP4, $this->provider()->resume( 'job' )->binary() );
    }


    public function testResumeLargeFile() : void
    {
        $size = 24 * 1024 * 1024;
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $this->response( ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]] );
        $this->response( str_repeat( 'x', $size ), ['Content-Type' => 'video/mp4'] );

        // the response is in memory already, so only copies of the video are measured
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $stream = $provider->resume( 'job' )->stream();

        $this->assertLessThan( 8 * 1024 * 1024, memory_get_peak_usage() - $before );
        $this->assertSame( $size, fstat( $stream )['size'] );
        $this->assertSame( 0, ftell( $stream ) );
    }


    public function testResumeMaxSize() : void
    {
        $id = '0b1f7c2e-4d3a-4e5b-9c6d-000000000007';
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $this->assertSame( 512 * 1024 * 1024, ( fn() => $this->maxResponseSize() )->call( $provider ) );

        $this->response( ['id' => $id, 'status' => 'succeeded', 'usage' => ['cost_usd' => 0.1], 'results' => [['artifact_index' => 0]]] );
        $this->response( str_repeat( 'x', 1001 ), ['Content-Type' => 'video/mp4'] );

        $response = $provider->withMaxResponseSize( 1000 )->resume( $id );

        try {
            $response->ready();
            $this->fail( 'No exception for an oversized video' );
        } catch( FailedException $e ) {
            $this->assertStringContainsString( 'maximum allowed size', $e->getMessage() );
        }

        $this->assertSame( 0.1, $response->usage()->used() );
    }


    public function testResumeNoFile() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( ['status' => 'succeeded', 'results' => []] );

        $this->expectException( FailedException::class );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000008' )->ready();
    }


    public function testResumeFailed() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000004', 'status' => 'failed', 'error' => ['message' => 'max_cost_too_low']] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'max_cost_too_low' );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000004' )->ready();
    }


    public function testResumeExpiredFile() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000005', 'status' => 'succeeded', 'results' => [['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000005/0']]] );
        $this->response( ['error' => ['message' => 'artifact_expired']], [], 404 );

        $this->expectException( FailedException::class );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000005' )->ready();
    }


    public function testPollTimeout() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] );
        $this->assertSame( 3600, ( fn() => $this->pollTimeout )->call( $this->provider() ) );

        $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'poll_timeout' => 60] );
        $this->assertSame( 60, ( fn() => $this->pollTimeout )->call( $this->provider() ) );
    }
}
