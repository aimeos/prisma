<?php

namespace Tests\Providers\Text;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Schema\Schema;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class AzureTest extends TestCase
{
    use MakesPrismaRequests;


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'azure', [] );
    }


    public function testStructured() : void
    {
        $schema = Schema::for( 'person', ['name' => Schema::string()] );

        $response = $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://myres.openai.azure.com'] )
            ->response( ['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"name":"Jane"}']]]], 'status' => 'completed', 'usage' => ['total_tokens' => 5]] )
            ->ensure( 'structure' )
            ->structure( 'Extract', $schema );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'json_schema', $body['text']['format']['type'] );
        } );

        $this->assertEquals( ['name' => 'Jane'], $response->structured() );
    }


    public function testWrite() : void
    {
        $response = $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://myres.openai.azure.com'] )
            ->response( ['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Hello']]]], 'status' => 'completed', 'usage' => ['total_tokens' => 5]] )
            ->ensure( 'write' )
            ->withThinkingBudget( 2048 )
            ->withMaxTokens( 500 )
            ->write( 'Say hi' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://myres.openai.azure.com/openai/v1/responses',
                (string) $request->getUri()
            );
            $this->assertEquals( 'test', $request->getHeaderLine( 'api-key' ) );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'gpt-6.1-sol', $body['model'] );
            $this->assertEquals( ['effort' => 'medium'], $body['reasoning'] );
            $this->assertEquals( 500, $body['max_output_tokens'] );
            $this->assertArrayNotHasKey( 'max_tokens', $body );
        } );

        $this->assertEquals( 'Hello', $response->text() );
    }


    public function testWriteWithUrlAndDeployment() : void
    {
        $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://custom.example.com/'] )
            ->response( ['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'ok']]]], 'status' => 'completed', 'usage' => ['total_tokens' => 5]] )
            ->model( 'my-deployment' )
            ->ensure( 'write' )
            ->write( 'hi' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://custom.example.com/openai/v1/responses',
                (string) $request->getUri()
            );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'my-deployment', $body['model'] );
        } );
    }


    public function testTranslate() : void
    {
        $response = $this->prisma( 'text', 'azure', ['api_key' => 'test'] )
            ->response( [
                ['translations' => [['text' => 'Hallo', 'to' => 'de']]],
                ['translations' => [['text' => 'Welt', 'to' => 'de']]],
            ] )
            ->ensure( 'translate' )
            ->translate( ['Hello', 'World'], 'de' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://api.cognitive.microsofttranslator.com/translate?api-version=3.0&to=de',
                (string) $request->getUri()
            );
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'test', $request->getHeaderLine( 'Ocp-Apim-Subscription-Key' ) );
            $this->assertFalse( $request->hasHeader( 'Ocp-Apim-Subscription-Region' ) );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( [['Text' => 'Hello'], ['Text' => 'World']], $body );
        } );

        $this->assertEquals( ['Hallo', 'Welt'], $response->texts() );
    }


    public function testTranslateError() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'azure', ['api_key' => 'test'] )
            ->response( ['error' => ['code' => 401000, 'message' => 'Unauthorized']], status: 401, reason: 'Unauthorized' )
            ->ensure( 'translate' )
            ->translate( ['Hello'], 'de' );
    }


    public function testTranslateWithOptions() : void
    {
        $response = $this->prisma( 'text', 'azure', ['api_key' => 'test'] )
            ->response( [['translations' => [['text' => '<b>Bonjour</b>', 'to' => 'fr']]]] )
            ->ensure( 'translate' )
            ->translate( ['<b>Hello</b>'], 'fr', 'en', null, ['textType' => 'html', 'allowFallback' => false, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            parse_str( $request->getUri()->getQuery(), $query );

            $this->assertEquals( 'en', $query['from'] );
            $this->assertEquals( 'fr', $query['to'] );
            $this->assertEquals( 'html', $query['textType'] );
            $this->assertEquals( 'false', $query['allowFallback'] );
            $this->assertArrayNotHasKey( 'unknown', $query );
        } );

        $this->assertEquals( ['<b>Bonjour</b>'], $response->texts() );
    }


    public function testTranslateIgnoresUrlOption() : void
    {
        $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://myres.openai.azure.com'] )
            ->response( [['translations' => [['text' => 'Hallo', 'to' => 'de']]]] )
            ->translate( ['Hello'], 'de', null, null, ['translate_url' => 'https://example.com'] );

        // the API key must not be sent to a host passed as option
        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.cognitive.microsofttranslator.com/translate?api-version=3.0&to=de', (string) $request->getUri() );
        } );
    }


    public function testTranslateWithUrl() : void
    {
        $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://myres.openai.azure.com', 'region' => 'westeurope',
            'translate_url' => 'https://myres.cognitiveservices.azure.com/translator/text/v3.0/'] )
            ->response( [['translations' => [['text' => 'Hallo', 'to' => 'de']]]] )
            ->ensure( 'translate' )
            ->translate( ['Hello'], 'de' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://myres.cognitiveservices.azure.com/translator/text/v3.0/translate?api-version=3.0&to=de',
                (string) $request->getUri()
            );
            $this->assertEquals( 'westeurope', $request->getHeaderLine( 'Ocp-Apim-Subscription-Region' ) );
        } );
    }


    public function testVectorize() : void
    {
        $response = $this->prisma( 'text', 'azure', ['api_key' => 'test', 'url' => 'https://myres.openai.azure.com'] )
            ->response( [
                'object' => 'list',
                'data' => [
                    ['object' => 'embedding', 'index' => 0, 'embedding' => [0.1, 0.2, 0.3]],
                ],
                'usage' => ['prompt_tokens' => 5, 'total_tokens' => 5],
            ] )
            ->ensure( 'vectorize' )
            ->vectorize( ['Hello world'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://myres.openai.azure.com/openai/v1/embeddings',
                (string) $request->getUri()
            );
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( ['Hello world'], $body['input'] );
        } );

        $this->assertEquals( [[0.1, 0.2, 0.3]], $response->vectors() );
        $this->assertEquals( 5, $response->usage()['used'] );
    }
}
