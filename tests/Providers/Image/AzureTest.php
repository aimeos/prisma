<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class AzureTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $base64 = base64_encode( 'PNG' );

        $response = $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myres.services.ai.azure.com'] )
            ->response( json_encode( ['data' => [['b64_json' => $base64]]] ) )
            ->ensure( 'imagine' )
            ->imagine( 'a fox', [], ['size' => '1536x1024', 'background' => 'transparent', 'web_grounding' => true, 'unknown' => 'x'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'https://myres.services.ai.azure.com/mai/v1/images/generations', (string) $request->getUri() );
            $this->assertEquals( 'test', $request->getHeaderLine( 'Ocp-Apim-Subscription-Key' ) );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'MAI-Image-2.7', $body['model'] );
            $this->assertEquals( 'a fox', $body['prompt'] );
            $this->assertEquals( 1536, $body['width'] );
            $this->assertEquals( 1024, $body['height'] );
            $this->assertEquals( 'transparent', $body['background'] );
            $this->assertTrue( $body['web_grounding'] );
            $this->assertArrayNotHasKey( 'size', $body );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );

        $this->assertEquals( $base64, $response->base64() );
    }


    public function testImagineError() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myres.services.ai.azure.com'] )
            ->response( ['error' => ['code' => 'BadRequest', 'message' => 'Invalid size']], status: 400, reason: 'Bad Request' )
            ->ensure( 'imagine' )
            ->imagine( 'a fox' );
    }


    #[TestWith( [[]] )]
    #[TestWith( [['url' => '']] )]
    #[TestWith( [['url' => 123]] )]
    public function testImagineNoUrl( array $config ) : void
    {
        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'Foundry resource' );

        $this->prisma( 'image', 'azure', ['api_key' => 'test'] + $config )
            ->response( ['data' => []] )
            ->ensure( 'imagine' )
            ->imagine( 'a fox' );
    }


    public function testImagineSizeList() : void
    {
        $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myres.services.ai.azure.com'] )
            ->response( json_encode( ['data' => [['b64_json' => 'iVBORw0KGgo=']]] ) )
            ->model( 'my-deployment' )
            ->ensure( 'imagine' )
            ->imagine( 'a fox', [], ['size' => ['21:9', '16:9']] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'my-deployment', $body['model'] );
            $this->assertEquals( 1536, $body['width'] );
            $this->assertEquals( 864, $body['height'] );
        } );
    }


    public function testImagineWithReferences() : void
    {
        $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myres.services.ai.azure.com'] )
            ->response( ['data' => [['b64_json' => base64_encode( 'PNG' )]]] )
            ->ensure( 'imagine' )
            ->imagine( 'combine both', [Image::fromBinary( 'PNG1', 'image/png' ), Image::fromBinary( 'JPG2', 'image/jpeg' )], [
                'auto_aspect_ratio' => true,
                'size' => '1024x1024',
            ] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://myres.services.ai.azure.com/mai/v1/images/edits', (string) $request->getUri() );
            $this->assertStringStartsWith( 'multipart/form-data', $request->getHeaderLine( 'Content-Type' ) );

            $body = $request->getBody()->getContents();
            $this->assertStringContainsString( 'name="model"', $body );
            $this->assertStringContainsString( 'MAI-Image-2.7', $body );
            $this->assertStringContainsString( 'combine both', $body );
            $this->assertStringContainsString( "name=\"auto_aspect_ratio\"\r\nContent-Length: 4\r\n\r\ntrue", $body );
            $this->assertEquals( 2, substr_count( $body, 'name="image"' ) );
            $this->assertStringContainsString( 'PNG1', $body );
            $this->assertStringContainsString( 'JPG2', $body );
            $this->assertStringContainsString( 'image/jpeg', $body );
            $this->assertStringNotContainsString( 'name="width"', $body );
        } );
    }


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'image', 'azure', ['region' => 'westeurope'] );
    }


    public function testRecognize() : void
    {
        $response = $this->prisma( 'image', 'azure', ['api_key' => 'test', 'region' => 'westeurope'] )
            ->response( json_encode( [
                'modelVersion' => '2023-10-01',
                'metadata' => ['width' => 800, 'height' => 600],
                'readResult' => ['blocks' => [
                    ['lines' => [['text' => 'This is'], ['text' => 'a test']]],
                    ['lines' => [['text' => 'Second block', 'words' => [['text' => 'Second', 'confidence' => 0.99]]]]],
                ]],
            ] ) )
            ->ensure( 'recognize' )
            ->recognize( Image::fromBinary( 'PNG', 'image/png' ), ['model-version' => 'latest', 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals(
                'https://westeurope.api.cognitive.microsoft.com/computervision/imageanalysis:analyze?api-version=2024-02-01&features=read&model-version=latest',
                (string) $request->getUri()
            );
            $this->assertEquals( 'test', $request->getHeaderLine( 'Ocp-Apim-Subscription-Key' ) );
            $this->assertEquals( 'application/octet-stream', $request->getHeaderLine( 'Content-Type' ) );
            $this->assertEquals( 'PNG', $request->getBody()->getContents() );
        } );

        $this->assertEquals( "This is\na test\n\nSecond block", $response->text() );
        $this->assertEquals( 0.99, $response->structured()[1]['lines'][0]['words'][0]['confidence'] );
        $this->assertEquals( '2023-10-01', $response->meta()['modelVersion'] );
        $this->assertEquals( 800, $response->meta()['metadata']['width'] );
    }


    public function testRecognizeError() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'image', 'azure', ['api_key' => 'test'] )
            ->response( ['error' => ['code' => 'InvalidRequest', 'message' => 'Invalid image']], status: 400, reason: 'Bad Request' )
            ->ensure( 'recognize' )
            ->recognize( Image::fromBinary( 'PNG', 'image/png' ) );
    }


    public function testRecognizeCustomUrl() : void
    {
        $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myvision.cognitiveservices.azure.com/'] )
            ->response( json_encode( ['readResult' => ['blocks' => []]] ) )
            ->ensure( 'recognize' )
            ->recognize( Image::fromBinary( 'PNG', 'image/png' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://myvision.cognitiveservices.azure.com/computervision/imageanalysis:analyze?api-version=2024-02-01&features=read',
                (string) $request->getUri()
            );
        } );
    }


    public function testRecognizeUrl() : void
    {
        $response = $this->prisma( 'image', 'azure', ['api_key' => 'test'] )
            ->response( json_encode( ['readResult' => ['blocks' => []]] ) )
            ->ensure( 'recognize' )
            ->recognize( Image::fromUrl( 'https://example.com/image.png' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertStringStartsWith( 'https://eastus.api.cognitive.microsoft.com/', (string) $request->getUri() );
            $this->assertEquals( '{"url":"https:\/\/example.com\/image.png"}', $request->getBody()->getContents() );
        } );

        $this->assertEquals( '', $response->text() );
    }


    public function testRepaint() : void
    {
        $this->prisma( 'image', 'azure', ['api_key' => 'test', 'url' => 'https://myres.services.ai.azure.com'] )
            ->response( ['data' => [['b64_json' => base64_encode( 'PNG' )]]] )
            ->ensure( 'repaint' )
            ->repaint( Image::fromBinary( 'PNG1', 'image/png' ), 'add a hat' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertStringEndsWith( '/mai/v1/images/edits', (string) $request->getUri() );

            $body = $request->getBody()->getContents();
            $this->assertStringContainsString( 'add a hat', $body );
            $this->assertEquals( 1, substr_count( $body, 'name="image"' ) );
        } );
    }
}
