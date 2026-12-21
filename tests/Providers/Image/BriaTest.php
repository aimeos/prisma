<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class BriaTest extends TestCase
{
    use MakesPrismaRequests;

    private const BASE = 'https://engine.prod.bria-api.com/v2/';
    private const IMAGE = 'https://example.com/in.png';
    private const RESULT = ['result' => ['image_url' => 'https://example.com/result.png', 'seed' => 42], 'request_id' => 'req-1'];


    public static function operations() : array
    {
        $image = Image::fromUrl( self::IMAGE, 'image/png' );
        $png = self::png( 20, 10 );

        return [
            'background' => ['background', [$image, 'On a beach', ['mode' => 'fibo2', 'seed' => 1, 'unknown' => 'x']], 'image/edit/replace_background', [
                'image' => self::IMAGE, 'prompt' => 'On a beach', 'mode' => 'fibo2', 'seed' => 1,
            ]],
            'erase' => ['erase', [Image::fromBinary( 'PNG', 'image/png' ), $image, ['mask_type' => 'automatic']], 'image/edit/erase', [
                'image' => base64_encode( 'PNG' ), 'mask' => self::IMAGE, 'mask_type' => 'automatic',
            ]],
            'imagine' => ['imagine', ['Lake', [$image], ['size' => '1920x1080', 'seed' => 5]], 'image/generate', [
                'prompt' => 'Lake', 'seed' => 5, 'aspect_ratio' => '16:9', 'images' => [self::IMAGE],
            ]],
            'inpaint' => ['inpaint', [$image, $image, 'A cat', ['negative_prompt' => 'dog']], 'image/edit/gen_fill', [
                'image' => self::IMAGE, 'mask' => self::IMAGE, 'prompt' => 'A cat', 'negative_prompt' => 'dog',
            ]],
            'isolate' => ['isolate', [$image, ['preserve_alpha' => false]], 'image/edit/remove_background', [
                'image' => self::IMAGE, 'preserve_alpha' => false,
            ]],
            'relocate' => ['relocate', [$image, Image::fromUrl( 'https://example.com/bg.png' )], 'image/edit/replace_background', [
                'image' => self::IMAGE, 'ref_images' => ['https://example.com/bg.png'],
            ]],
            'repaint' => ['repaint', [$image, 'Make it winter', ['seed' => 3]], 'image/edit', [
                'images' => [self::IMAGE], 'instruction' => 'Make it winter', 'seed' => 3,
            ]],
            'uncrop' => ['uncrop', [Image::fromBinary( $png, 'image/png' ), 1, 2, 3, 4, ['prompt' => 'Sky']], 'image/edit/expand', [
                'image' => base64_encode( $png ), 'canvas_size' => [26, 14], 'original_image_size' => [20, 10],
                'original_image_location' => [4, 1], 'prompt' => 'Sky',
            ]],
        ];
    }


    #[DataProvider( 'operations' )]
    public function testRequest( string $method, array $args, string $path, array $body ) : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( self::RESULT );

        $response = $this->provider()->ensure( $method )->$method( ...$args );

        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Image::class, $response->first() );
        $this->assertSame( 'https://example.com/result.png', $response->first()?->url() );
        $this->assertSame( 42, $response->meta()['seed'] );
        $this->assertSame( 'req-1', $response->meta()['request_id'] );
        $this->assertFalse( isset( $response->meta()['image_url'] ) );
        $this->assertSame( 64 * 1024 * 1024, ( new \ReflectionProperty( File::class, 'maxBytes' ) )->getValue( $response->first() ) );
        $this->assertSame( 'test', $this->requests()[0]->getHeaderLine( 'api_token' ) );
        $this->assertRequest( $path, $body + ['sync' => true] );
    }


    public function testImagine4MP() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( $this->accepted(), [], 202 );

        $response = $this->provider()->imagine( 'Lake', [], ['resolution' => '4MP'] );

        $this->assertSame( 'req-2', $response->jobId() );
        $this->assertRequest( 'image/generate', ['prompt' => 'Lake', 'resolution' => '4MP'] );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->imagine( 'Lake', [$this->image(), $this->image()] );
    }


    public function testSyncAccepted() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( $this->accepted(), [], 202 );
        $this->response( ['status' => 'COMPLETED', 'request_id' => 'req-2'] + self::RESULT );

        $response = $this->provider()->isolate( $this->image() );

        $this->assertSame( 'req-2', $response->jobId() );
        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://example.com/result.png', $response->first()?->url() );
        $this->assertSame( self::BASE . 'status/req-2', (string) $this->requests()[1]->getUri() );
    }


    public function testSyncNoResult() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( ['result' => []] );

        $this->expectException( FailedException::class );
        $this->provider()->isolate( $this->image() );
    }


    public function testResumeCompleted() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )
            ->response( ['status' => 'IN_PROGRESS', 'request_id' => 'req-2'] );
        $this->response( ['status' => 'COMPLETED', 'request_id' => 'req-2'] + self::RESULT );

        $response = $this->provider()->ensure( 'resume' )->resume( 'req-2' );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 'IN_PROGRESS', $response->meta()['status'] );
        $this->assertSame( 5, $response->retryAfter() );
        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://example.com/result.png', $response->first()?->url() );
    }


    public function testResumeUnknown() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( ['status' => 'UNKNOWN'] );

        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'Unknown Bria request status' );
        $this->provider()->resume( 'req-2' )->ready();
    }


    public function testUpscale() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] )->response( $this->accepted(), [], 202 );
        $this->response( ['status' => 'COMPLETED', 'request_id' => 'req-2'] + self::RESULT );

        $response = $this->provider()->ensure( 'upscale' )->upscale( $this->image(), 4, ['input_sharpness' => 0.5] );

        $this->assertSame( 'req-2', $response->jobId() );
        $this->assertSame( 'https://example.com/result.png', $response->first()?->url() );
        $this->assertRequest( 'image/upscale/exact', [
            'image' => self::IMAGE, 'upscale_factor' => 4, 'input_sharpness' => 0.5,
        ] );
    }


    public function testUpscaleFactor() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->upscale( $this->image(), 9 );
    }


    public function testBaseUrl() : void
    {
        $this->prisma( 'image', 'bria', ['api_key' => 'test', 'url' => 'https://bria.example.com/v2/'] )->response( self::RESULT );

        $this->provider()->isolate( $this->image() );

        $this->assertSame( 'https://bria.example.com/v2/image/edit/remove_background', (string) $this->requests()[0]->getUri() );
    }


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );
        $this->prisma( 'image', 'bria', [] )->provider();
    }


    private function accepted() : array
    {
        return ['request_id' => 'req-2', 'status_url' => self::BASE . 'status/req-2'];
    }


    private function assertRequest( string $path, array $body ) : void
    {
        $request = $this->requests()[0];

        $this->assertSame( self::BASE . $path, (string) $request->getUri() );
        $this->assertSame( $body, json_decode( (string) $request->getBody(), true ) );
    }


    private function image() : Image
    {
        return Image::fromUrl( self::IMAGE, 'image/png' );
    }


    private static function png( int $width, int $height ) : string
    {
        ob_start();
        imagepng( imagecreatetruecolor( $width, $height ) );

        return (string) ob_get_clean();
    }
}
