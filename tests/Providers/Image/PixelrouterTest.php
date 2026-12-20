<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixelrouterTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-1', 'status' => 'pending'], ['Retry-After' => '8'], 202 );
        $this->response( [
            'id' => 'gen-1', 'status' => 'completed', 'type' => 'image', 'model' => 'test/image',
            'cost_usd' => 0.02, 'output' => 'https://example.com/lake.png?sig=abc',
        ] );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [], ['size' => '1920x1080', 'seed' => 42] );

        $this->assertSame( 'gen-1', $response->jobId() );
        $this->assertSame( 8, $response->retryAfter() );
        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Image::class, $response->first() );
        $this->assertSame( 'https://example.com/lake.png?sig=abc', $response->first()?->url() );
        $this->assertSame( 0.02, $response->meta()['cost_usd'] );
        $this->assertFalse( isset( $response->meta()['output'] ) );

        $requests = $this->requests();
        $this->assertSame( 'https://pixelrouter.ai/v1/generations', (string) $requests[0]->getUri() );
        $this->assertSame( 'Bearer test', $requests[0]->getHeaderLine( 'Authorization' ) );
        $this->assertNotEmpty( $requests[0]->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( [
            'type' => 'image', 'model' => 'auto',
            'prompt' => 'Lake', 'aspect_ratio' => '16:9', 'max_cost' => 0.1,
        ], json_decode( (string) $requests[0]->getBody(), true ) );
        $this->assertSame( 'https://pixelrouter.ai/v1/generations/gen-1', (string) $requests[1]->getUri() );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-2', 'status' => 'pending'], [], 202 );

        $this->provider()->model( 'test/edit' )->imagine( 'Make it winter', [
            Image::fromUrl( 'https://example.com/lake.png', 'image/png' ),
        ], ['max_cost' => 0.5] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'test/edit', $body['model'] );
        $this->assertSame( 0.5, $body['max_cost'] );
        $this->assertSame( ['https://example.com/lake.png'], $body['reference_images'] );
    }


    public function testImagineInlineReference() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->imagine( 'Make it winter', [Image::fromBinary( 'PNG', 'image/png' )] );
    }


    public function testResumeSandboxSample() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] )
            ->response( [
                'id' => 'gen-1', 'status' => 'completed', 'sandbox' => true,
                'output' => '/media/sample.jpg',
            ] );

        $response = $this->provider()->resume( 'gen-1' );

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://pixelrouter.ai/media/sample.jpg', $response->first()?->url() );
    }


    public function testResumeFailed() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-3', 'status' => 'failed', 'error' => ['message' => 'Content rejected']] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'Content rejected' );
        $this->provider()->ensure( 'resume' )->resume( 'gen-3' )->ready();
    }


    public function testResumePending() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] )
            ->response( ['id' => 'gen-1', 'status' => 'unknown'], ['Retry-After' => '12'] );

        $response = $this->provider()->resume( 'gen-1' );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 12, $response->retryAfter() );
    }


    public function testPollTimeout() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test'] );
        $this->assertSame( 1800, ( fn() => $this->pollTimeout )->call( $this->provider() ) );

        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test', 'poll_timeout' => 60] );
        $this->assertSame( 60, ( fn() => $this->pollTimeout )->call( $this->provider() ) );
    }


    public function testUrl() : void
    {
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'test', 'url' => 'https://gateway.example/pixelrouter/'] )
            ->response( ['id' => 'gen-4', 'status' => 'pending'], [], 202 );
        $this->response( ['id' => 'gen-4', 'status' => 'pending'] );

        $this->provider()->imagine( 'Lake' )->ready();

        $requests = $this->requests();
        $this->assertSame( 'https://gateway.example/pixelrouter/generations', (string) $requests[0]->getUri() );
        $this->assertSame( 'https://gateway.example/pixelrouter/generations/gen-4', (string) $requests[1]->getUri() );
    }
}
