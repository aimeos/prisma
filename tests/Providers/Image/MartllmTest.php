<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MartllmTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'image', 'martllm', ['api_key' => 'test'] )
            ->response( ['data' => [['b64_json' => base64_encode( 'PNG' )]], 'usage' => ['cost_usd' => 0.029]] );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [], ['size' => '1920x1080', 'resolution' => '2K', 'seed' => 42, 'fps' => 24] );

        $this->assertInstanceOf( Image::class, $response->first() );
        $this->assertSame( 'PNG', $response->binary() );
        $this->assertSame( 0.029, $response->usage()->used() );

        $request = $this->requests()[0];
        $this->assertSame( 'https://api.martllm.com/v1/images/generations', (string) $request->getUri() );
        $this->assertSame( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );
        $this->assertSame( [
            'model' => 'bytedance/seedream-v5-5', 'prompt' => 'Lake', 'response_format' => 'b64_json',
            'resolution' => '2K', 'seed' => 42, 'aspect_ratio' => '16:9',
        ], json_decode( (string) $request->getBody(), true ) );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'image', 'martllm', ['api_key' => 'test'] )
            ->response( ['data' => [['b64_json' => base64_encode( 'PNG' )]]] );

        $this->provider()->imagine( 'Make it winter', [
            Image::fromUrl( 'https://example.com/lake.png', 'image/png' ),
            Image::fromBinary( 'REF', 'image/png' ),
        ], ['max_cost' => 0.05] );

        $request = $this->requests()[0];
        $body = json_decode( (string) $request->getBody(), true );

        $this->assertSame( 'https://api.martllm.com/v1/images/edits', (string) $request->getUri() );
        $this->assertSame( 'bytedance/seedream-v5-5-edit', $body['model'] );
        $this->assertSame( 0.05, $body['max_cost'] );
        $this->assertSame( ['https://example.com/lake.png', 'data:image/png;base64,' . base64_encode( 'REF' )], $body['input_images'] );
    }


    public function testImagineModel() : void
    {
        $this->prisma( 'image', 'martllm', ['api_key' => 'test', 'url' => 'https://example.com/v1/'] )
            ->response( ['data' => [['b64_json' => base64_encode( 'PNG' )]]] );

        $this->provider()->model( 'google/nano-banana-3' )->imagine( 'Lake' );

        $request = $this->requests()[0];
        $this->assertSame( 'https://example.com/v1/images/generations', (string) $request->getUri() );
        $this->assertSame( 'google/nano-banana-3', json_decode( (string) $request->getBody(), true )['model'] );
    }


    public function testImagineNoImage() : void
    {
        $this->prisma( 'image', 'martllm', ['api_key' => 'test'] )->response( ['data' => []] );

        $this->expectException( PrismaException::class );
        $this->provider()->imagine( 'Lake' );
    }


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );
        $this->prisma( 'image', 'martllm' )->provider();
    }
}
