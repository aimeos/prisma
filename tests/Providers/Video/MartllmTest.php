<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MartllmTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'queued'], [], 202 );
        $this->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'running', 'progress' => 0.5], [], 202 );
        $this->response( [
            'id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'succeeded', 'usage' => ['cost_usd' => 0.149],
            'results' => [['url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000001/0']],
        ] );
        $this->response( 'MP4', ['Content-Type' => 'video/mp4'] );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromBinary( 'END', 'image/png' ),
        ], ['duration' => 5.4, 'aspectRatio' => '16:9', 'audio' => true, 'resolution' => '480p', 'fps' => 24] );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 0.5, $response->meta()['progress'] );
        $this->assertTrue( $response->ready() );
        $this->assertSame( '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', $response->jobId() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'MP4', $response->binary() );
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


    public function testResumeOtherHost() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000003', 'status' => 'succeeded', 'results' => [['url' => 'https://example.com/out.mp4']]] );

        $response = $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000003' );

        // the API key is never sent to other hosts
        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://example.com/out.mp4', $response->first()?->url() );
        $this->assertCount( 1, $this->requests() );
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
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000005', 'status' => 'succeeded', 'results' => [['url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000005/0']]] );
        $this->response( ['error' => ['message' => 'artifact_expired']], [], 404 );

        $this->expectException( FailedException::class );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000005' )->ready();
    }


    public function testResumeInvalidId() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] );

        foreach( ['', '../balance', '0b1f7c2e-4d3a-4e5b-9c6d-000000000001/../../balance', '0b1f7c2e-4d3a-4e5b-9c6d-000000000001?x=1'] as $id )
        {
            try {
                $this->provider()->resume( $id );
                $this->fail( 'No exception for job ID "' . $id . '"' );
            } catch( BadRequestException $e ) {
                $this->assertSame( 'Invalid MartLLM job ID', $e->getMessage() );
            }
        }

        $this->assertSame( [], $this->requests() );
    }


    public function testCancel() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000006', 'status' => 'canceled'] );

        $this->provider()->ensure( 'cancel' )->cancel( '0b1f7c2e-4d3a-4e5b-9c6d-000000000006' );

        $request = $this->requests()[0];
        $this->assertSame( 'DELETE', $request->getMethod() );
        $this->assertSame( 'https://api.martllm.com/v1/video/generations/0b1f7c2e-4d3a-4e5b-9c6d-000000000006', (string) $request->getUri() );
    }


    public function testPollTimeout() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] );
        $this->assertSame( 3600, ( fn() => $this->pollTimeout )->call( $this->provider() ) );

        $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'poll_timeout' => 60] );
        $this->assertSame( 60, ( fn() => $this->pollTimeout )->call( $this->provider() ) );
    }
}
