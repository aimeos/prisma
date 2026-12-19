<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class ImagineartTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['status' => 'success', 'data' => ['id' => 'gen-1', 'status' => 'pending']], [], 202 );
        $this->response( ['status' => 'success', 'data' => ['id' => 'gen-1', 'status' => 'processing']] );
        $this->response( ['status' => 'success', 'data' => [
            'id' => 'gen-1', 'status' => 'completed', 'model' => 'imagineart-2.0',
            'images' => [['url' => 'https://example.com/cat.png?sig=abc']],
        ]] );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'A grumpy cat', [], [
            'size' => '1920x1080',
            'seed' => 42,
        ] );

        $this->assertSame( 'gen-1', $response->jobId() );
        $this->assertFalse( $response->ready() );
        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Image::class, $response->first() );
        $this->assertSame( 'https://example.com/cat.png?sig=abc', $response->first()?->url() );
        $this->assertSame( 'completed', $response->meta()['status'] );
        $this->assertFalse( isset( $response->meta()['images'] ) );

        $requests = $this->requests();
        $this->assertSame( 'https://api.imagine.art/v1/image/generate', (string) $requests[0]->getUri() );
        $this->assertSame( 'Bearer test', $requests[0]->getHeaderLine( 'Authorization' ) );
        $this->assertSame( [
            'model' => 'imagineart-2.0',
            'input' => ['prompt' => 'A grumpy cat', 'aspect_ratio' => '16:9'],
        ], json_decode( (string) $requests[0]->getBody(), true ) );
        $this->assertSame(
            'https://api.imagine.art/v1/generations/gen-1/status',
            (string) $requests[1]->getUri()
        );
    }


    public function testImagineEdit() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-2', 'status' => 'pending']], [], 202 );

        $this->provider()->imagine( 'Make it winter', [
            Image::fromUrl( 'https://example.com/cat.png', 'image/png' ),
        ], ['aspect_ratio' => 'auto'] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'imagineart-2.0-edit', $body['model'] );
        $this->assertSame( ['https://example.com/cat.png'], $body['input']['image_urls'] );
        $this->assertSame( 'auto', $body['input']['aspect_ratio'] );
    }


    public function testImagineModel() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-3', 'status' => 'pending']], [], 202 );

        $this->provider()->model( 'imagineart-1.5-pro' )
            ->imagine( 'A lighthouse', [], ['style' => 'kodak'] )->jobId();

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'imagineart-1.5-pro', $body['model'] );
        $this->assertSame( 'kodak', $body['input']['style'] );
    }


    public function testImagineBinaryImage() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->imagine( 'Make it winter', [Image::fromBinary( 'PNG', 'image/png' )] );
    }


    public function testImagineFailed() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-4', 'status' => 'pending']], [], 202 );
        $this->response( ['data' => ['id' => 'gen-4', 'status' => 'failed', 'error' => 'Content blocked']] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'Content blocked' );
        $this->provider()->imagine( 'A grumpy cat' )->ready();
    }


    public function testImagineSize() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => ['id' => 'gen-6', 'status' => 'pending']], [], 202 );
        $this->response( ['data' => ['id' => 'gen-7', 'status' => 'pending']], [], 202 );

        $this->provider()->imagine( 'A grumpy cat', [], ['size' => '21:9'] )->jobId();
        $this->provider()->imagine( 'A grumpy cat', [], ['size' => '832x1216'] )->jobId();

        $requests = $this->requests();
        $this->assertSame( '16:9', json_decode( (string) $requests[0]->getBody(), true )['input']['aspect_ratio'] );
        $this->assertSame( '9:16', json_decode( (string) $requests[1]->getBody(), true )['input']['aspect_ratio'] );
    }


    public function testResume() : void
    {
        $this->prisma( 'image', 'imagineart', ['api_key' => 'test'] )
            ->response( ['data' => [
                'id' => 'gen-5', 'status' => 'completed',
                'images' => [['url' => 'https://example.com/cat.png']],
            ]] );

        $response = $this->provider()->ensure( 'resume' )->resume( 'gen-5' );

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'gen-5', $response->jobId() );
        $this->assertSame(
            'https://api.imagine.art/v1/generations/gen-5/status',
            (string) $this->requests()[0]->getUri()
        );
    }
}
