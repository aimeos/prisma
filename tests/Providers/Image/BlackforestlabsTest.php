<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\NotFoundException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class BlackforestlabsTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $prisma = $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "Processing",
            "polling_url": "https://api.bfl.ai/v1/get_result?id=1"
        }' );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "Processing"
        }' );

        $file = $prisma->response( '{
                "id": "image_1234567890",
                "status": "Ready",
                "sample": "https://localhost/test.png"
            }' )->ensure( 'imagine' )
            ->imagine( 'prompt', [Image::fromBinary( 'PNG', 'image/png' ), Image::fromBinary( 'JPG', 'image/jpeg' )], [
                'mode' => 'fast',
                'grounding' => 'auto',
                'resolution' => '2k',
                'seed' => 1,
            ] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'test', $request->getHeaderLine( 'x-key' ) );
            $this->assertEquals( 'https://api.bfl.ai/v1/flux-3.1-image', (string) $request->getUri() );
            $this->assertSame( [
                'prompt' => 'prompt',
                'mode' => 'fast',
                'grounding' => 'auto',
                'resolution' => '2k',
                'output_format' => 'png',
                'images' => [base64_encode( 'PNG' ), base64_encode( 'JPG' )],
            ], json_decode( (string) $request->getBody(), true ) );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( 'https://localhost/test.png', $file->url() );
        // the requested output format, so no request for detecting the mime type
        $this->assertEquals( 'image/png', $file->mimeType() );
    }


    public function testImagineSize() : void
    {
        $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] )
            ->response( ['id' => 'image_1', 'polling_url' => 'https://api.bfl.ai/v1/get_result?id=1'] )
            ->imagine( 'prompt', [], ['size' => ['1536x1024', '1024x1024']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( (string) $request->getBody(), true );
            $this->assertSame( 1536, $body['width'] );
            $this->assertSame( 1024, $body['height'] );
            $this->assertArrayNotHasKey( 'size', $body );
        } );
    }


    public function testImagineSizeRatio() : void
    {
        $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] )
            ->response( ['id' => 'image_1', 'polling_url' => 'https://api.bfl.ai/v1/get_result?id=1'] )
            ->model( 'flux-kontext-pro' )
            ->imagine( 'prompt', [], ['size' => '1792x1024'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( (string) $request->getBody(), true );
            $this->assertSame( '7:4', $body['aspect_ratio'] );
            $this->assertArrayNotHasKey( 'size', $body );
        } );
    }


    public function testImagineSizeLimit() : void
    {
        $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] )
            ->response( ['id' => 'image_1', 'polling_url' => 'https://api.bfl.ai/v1/get_result?id=1'] )
            ->model( 'flux-pro-1.1' )
            ->imagine( 'prompt', [], ['size' => ['2048x1152', '1440x800']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( (string) $request->getBody(), true );
            // 2048 exceeds the maximum of 1440 pixels
            $this->assertSame( 1440, $body['width'] );
            $this->assertSame( 800, $body['height'] );
        } );
    }


    public function testImagineSizeMegapixels() : void
    {
        $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] )
            ->response( ['id' => 'image_1', 'polling_url' => 'https://api.bfl.ai/v1/get_result?id=1'] )
            ->imagine( 'prompt', [], ['size' => ['8192x8192', '4096x2304']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( (string) $request->getBody(), true );
            // 8192x8192 exceeds the maximum of 16.82 megapixels
            $this->assertSame( 4096, $body['width'] );
            $this->assertSame( 2304, $body['height'] );
        } );
    }


    public function testImagineNotFound() : void
    {
        $prisma = $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] );
        $prisma->response( ['id' => 'image_1', 'polling_url' => 'https://api.bfl.ai/v1/get_result?id=1'] );
        $prisma->response( ['id' => 'image_1', 'status' => 'Task not found'] );
        $file = $prisma->response( ['id' => 'image_1', 'status' => 'Pending'] )->imagine( 'prompt' );

        try {
            $file->ready();
            $this->fail( 'NotFoundException expected' );
        } catch( NotFoundException $e ) {
            $this->assertNotInstanceOf( FailedException::class, $e );
        }

        // an unknown job isn't a failed one, so the caller decides if it's polled again
        $this->assertFalse( $file->ready() );
    }


    public function testImagineNoPollingUrl() : void
    {
        $this->expectException( FailedException::class );

        $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] )
            ->response( ['id' => 'image_1'] )
            ->imagine( 'prompt' );
    }


    public function testRepaint() : void
    {
        $mock = $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] );
        $mock->response( ['polling_url' => 'https://api.bfl.ai/v1/get_result?id=1', 'cost' => 4] );
        $file = $mock->response( ['status' => 'Ready', 'result' => ['sample' => 'https://example.com/edited.png']] )
            ->model( 'flux-2-pro' )->ensure( 'repaint' )
            ->repaint( Image::fromBinary( 'PNG', 'image/png' ), 'Winter', ['seed' => 0, 'unknown' => true, 'prompt' => 'ignored'] );

        $this->assertPrismaRequest( function( $request ) {
            $this->assertSame( 'https://api.bfl.ai/v1/flux-2-pro', (string) $request->getUri() );
            $this->assertSame( ['prompt' => 'Winter', 'seed' => 0, 'output_format' => 'png', 'input_image' => base64_encode( 'PNG' )],
                json_decode( (string) $request->getBody(), true ) );
        } );

        $this->assertTrue( $file->ready() );
        $this->assertSame( 'https://example.com/edited.png', $file->url() );
        $this->assertSame( 4.0, $file->usage()['used'] );
    }


    public function testInpaint() : void
    {
        $prisma = $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "processing",
            "polling_url": "https://api.bfl.ai/v1/get_result?id=1"
        }' );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "Processing"
        }' );

        $file = $prisma->response( '{
                "id": "image_1234567890",
                "status": "Ready",
                "sample": "https://localhost/test.png"
            }' )->ensure( 'inpaint' )
            ->inpaint(
                Image::fromBinary( 'PNG', 'image/png' ),
                Image::fromBinary( 'PNG', 'image/png' ),
                'prompt'
            );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.bfl.ai/v1/flux-pro-1.0-fill', (string) $request->getUri() );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( 'https://localhost/test.png', $file->url() );
    }


    public function testUncrop() : void
    {
        $prisma = $this->prisma( 'image', 'blackforestlabs', ['api_key' => 'test'] );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "Processing",
            "polling_url": "https://api.bfl.ai/v1/get_result?id=1"
        }' );
        $prisma->response( '{
            "id": "image_1234567890",
            "status": "Processing"
        }' );

        $file = $prisma->response( '{
                "id": "image_1234567890",
                "status": "Ready",
                "sample": "https://localhost/test.png"
            }' )->ensure( 'uncrop' )
            ->uncrop( Image::fromBinary( 'PNG', 'image/png' ), 100, 0, 0, 0, ['output_format' => 'jpeg'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.bfl.ai/v1/flux-pro-1.0-expand', (string) $request->getUri() );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( 'https://localhost/test.png', $file->url() );
        $this->assertEquals( 'image/jpeg', $file->mimeType() );
    }
}
