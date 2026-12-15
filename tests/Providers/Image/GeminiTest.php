<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class GeminiTest extends TestCase
{
    use MakesPrismaRequests;


    public function testDescribe() : void
    {
        $response = $this->prisma( 'image', 'gemini', ['api_key' => 'test'] )
            ->response( json_encode( [
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => 'an image description'
                        ]]
                    ]
                ]]
            ] ) )
            ->ensure( 'describe' )
            ->describe( Image::fromBinary( 'PNG', 'image/png' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3-pro-image:generateContent', (string) $request->getUri() );
        } );

        $this->assertEquals( 'an image description', $response->text() );
    }


    public function testDescribeParts() : void
    {
        $response = $this->prisma( 'image', 'gemini', ['api_key' => 'test'] )
            ->response( json_encode( [
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'thinking', 'thought' => true], ['text' => 'an image '], ['text' => 'description']]],
                    'metadata' => ['id' => 'x'],
                ]],
                'usageMetadata' => ['totalTokenCount' => 42],
            ] ) )
            ->describe( Image::fromBinary( 'PNG', 'image/png' ), null, ['temperature' => 0.2, 'unknown' => 1] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( ['responseModalities' => ['TEXT'], 'temperature' => 0.2], $body['generationConfig'] );
        } );

        $this->assertEquals( 'an image description', $response->text() );
        $this->assertEquals( 42.0, $response->usage()['used'] );
        $this->assertEquals( 'x', $response->meta()['id'] );
    }


    public function testImagineSize() : void
    {
        $this->prisma( 'image', 'gemini', ['api_key' => 'test'] )
            ->response( json_encode( ['candidates' => [['content' => ['parts' => [['inlineData' => [
                'mimeType' => 'image/png', 'data' => base64_encode( 'PNG' )
            ]]]]]]] ) )
            ->imagine( 'prompt', [], ['size' => ['1792x1024', '1024x1024']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( (string) $request->getBody(), true );
            $this->assertSame( ['aspectRatio' => '16:9'], $body['generationConfig']['imageConfig'] );
        } );
    }


    public function testImagine() : void
    {
        $file = $this->prisma( 'image', 'gemini', ['api_key' => 'test'] )
            ->response( json_encode( [
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'inlineData' => [
                                'mimeType' => 'image/png',
                                'data' => base64_encode( 'PNG' )
                            ]
                        ], [
                            'text' => 'PNG image'
                        ]]
                    ]
                ]]
            ] ) )
            ->ensure( 'imagine' )
            ->imagine( 'prompt' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'test', $request->getHeaderLine( 'x-goog-api-key' ) );
            $this->assertEquals( 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3-pro-image:generateContent', (string) $request->getUri() );
        } );

        $this->assertEquals( 'PNG', $file->binary() );
        $this->assertEquals( 'image/png', $file->mimeType() );
    }


    public function testRepaint() : void
    {
        $file = $this->prisma( 'image', 'gemini', ['api_key' => 'test'] )
            ->response( json_encode( [
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'inlineData' => [
                                'mimeType' => 'image/png',
                                'data' => base64_encode( 'PNG' )
                            ]
                        ]]
                    ]
                ]]
            ] ) )
            ->ensure( 'repaint' )
            ->repaint( Image::fromBinary( 'PNG', 'image/png' ), 'prompt' );

        $this->assertEquals( 'PNG', $file->binary() );
        $this->assertEquals( 'image/png', $file->mimeType() );
    }
}
