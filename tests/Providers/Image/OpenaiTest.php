<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class OpenaiTest extends TestCase
{
    use MakesPrismaRequests;


    public function testDescribe() : void
    {
        $response = $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( '{
                "id": "resp_abc123",
                "status": "completed",
                "model": "gpt-4.1",
                "output": [{
                    "type": "message",
                    "role": "assistant",
                    "content": [{
                        "type": "output_text",
                        "text": "an image description"
                    }]
                }],
                "usage": {
                    "total_tokens": 154
                }
            }' )
            ->ensure( 'describe' )
            ->describe( Image::fromBinary( 'PNG', 'image/png' ), 'en', ['temperature' => 0.2, 'unknown' => 1] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.openai.com/v1/responses', (string) $request->getUri() );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'gpt-6.2-sol', $body['model'] );
            $this->assertEquals( 0.2, $body['temperature'] );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );

        $this->assertEquals( 'an image description', $response->text() );
    }


    public function testImagine() : void
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVQI12NgYGAAAAAEAAEnNCcKAAAAAElFTkSuQmCC';
        $file = $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( [
                'created' => 1713833628,
                'data' => [['b64_json' => $base64]],
                'usage' => [
                    "total_tokens" => 100,
                    "input_tokens" => 50,
                    "output_tokens" => 50,
                    "input_tokens_details" => [
                        "text_tokens" => 10,
                        "image_tokens" => 40
                    ]
                ]
            ] ) )
            ->ensure( 'imagine' )
            ->imagine( 'prompt', [], [
                'background' => 'transparent',
                'moderation' => 'low',
                'output_format' => 'webp',
                'quality' => 'high',
                'size' => '2048x1152',
            ] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'Bearer test', $request->getHeaderLine( 'authorization' ) );
            $this->assertEquals( 'https://api.openai.com/v1/images/generations', (string) $request->getUri() );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'gpt-image-2.6-sunburst', $body['model'] );
            $this->assertEquals( 'transparent', $body['background'] );
            $this->assertEquals( 'low', $body['moderation'] );
            $this->assertEquals( 'webp', $body['output_format'] );
            $this->assertEquals( 'high', $body['quality'] );
            $this->assertEquals( '2048x1152', $body['size'] );
        } );

        $this->assertEquals( $base64, $file->base64() );
        $this->assertEquals( 'image/png', $file->mimeType() );
        $this->assertEquals( ['created' => 1713833628], $file->meta()->all() );
        $this->assertEquals( [
            'used' => 100,
            "total_tokens" => 100,
            "input_tokens" => 50,
            "output_tokens" => 50,
            "input_tokens_details" => [
                "text_tokens" => 10,
                "image_tokens" => 40
            ]
        ], $file->usage()->all() );
    }


    public function testImagineSizeList() : void
    {
        $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( ['created' => 1713833628, 'data' => [['b64_json' => 'iVBORw0KGgo=']]] ) )
            ->model( 'dall-e-3' )
            ->ensure( 'imagine' )
            ->imagine( 'prompt', [], ['size' => ['1536x1024', '1792x1024', '1024x1024']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            // the first size supported by the model is used
            $this->assertEquals( '1792x1024', $body['size'] );
        } );
    }


    public function testImagineSizeListAny() : void
    {
        $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( ['created' => 1713833628, 'data' => [['b64_json' => 'iVBORw0KGgo=']]] ) )
            ->ensure( 'imagine' )
            ->imagine( 'prompt', [], ['size' => ['2048x1152', '1024x1024']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( '2048x1152', $body['size'] );
        } );
    }


    public function testImagineSizeListClosest() : void
    {
        $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( ['created' => 1713833628, 'data' => [['b64_json' => 'iVBORw0KGgo=']]] ) )
            ->model( 'dall-e-2' )
            ->ensure( 'imagine' )
            ->imagine( 'prompt', [], ['size' => ['1536x1024', '1792x1024']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            // dall-e-2 only supports square sizes
            $this->assertEquals( '1024x1024', $body['size'] );
        } );
    }


    public function testInpaint() : void
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVQI12NgYGAAAAAEAAEnNCcKAAAAAElFTkSuQmCC';
        $file = $this->prisma( 'image', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( [
                'data' => [['b64_json' => $base64]],
            ] ) )
            ->ensure( 'inpaint' )
            ->inpaint(
                Image::fromBinary( 'PNG', 'image/png' ),
                Image::fromBase64( $base64, 'image/png' ),
                'prompt'
            );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.openai.com/v1/images/edits', (string) $request->getUri() );
            $this->assertStringContainsString( 'gpt-image-2.6-sunburst', $request->getBody()->getContents() );
        } );

        $this->assertEquals( $base64, $file->base64() );
        $this->assertEquals( 'image/png', $file->mimeType() );
    }
}
