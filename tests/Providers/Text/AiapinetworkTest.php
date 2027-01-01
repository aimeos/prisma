<?php

namespace Tests\Providers\Text;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Tools;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class AiapinetworkTest extends TestCase
{
    use MakesPrismaRequests;


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'aiapinetwork', [] );
    }


    public function testStream() : void
    {
        $response = $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test'] )
            ->streamResponse( [
                ['data' => ['choices' => [['delta' => ['content' => 'Hello']]]]],
                ['data' => ['choices' => [['delta' => ['content' => ' world']]]]],
                ['data' => ['choices' => [['delta' => [], 'finish_reason' => 'stop']], 'usage' => ['total_tokens' => 3]]],
                ['data' => '[DONE]'],
            ] )
            ->stream( 'Say hello' );

        $this->assertEquals( 'Hello world', $response->text() );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'https://api.aiapi.network/v1/chat/completions', (string) $request->getUri() );
            $this->assertTrue( $body['stream'] );
        } );
    }


    public function testStructure() : void
    {
        $schema = Schema::for( 'person', ['name' => Schema::string()] );

        $response = $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test'] )
            ->response( [
                'choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"name":"Jane"}']]],
                'usage' => ['total_tokens' => 4],
            ] )
            ->structure( 'Extract', $schema );

        $this->assertEquals( ['name' => 'Jane'], $response->structured() );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'json_schema', $body['response_format']['type'] );
            $this->assertEquals( 'person', $body['response_format']['json_schema']['name'] );
        } );
    }


    public function testVectorize() : void
    {
        $response = $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test'] )
            ->response( [
                'data' => [['embedding' => [0.1, 0.2]]],
                'usage' => ['total_tokens' => 2],
            ] )
            ->vectorize( ['hello'], 256 );

        $this->assertEquals( [[0.1, 0.2]], $response->vectors() );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'https://api.aiapi.network/v1/embeddings', (string) $request->getUri() );
            $this->assertEquals( 'text-embedding-3-large', $body['model'] );
            $this->assertEquals( 256, $body['dimensions'] );
        } );
    }


    public function testWriteWithSiteHeadersAndOptions() : void
    {
        $response = $this->prisma( 'text', 'aiapinetwork', [
            'api_key' => 'test',
            'site' => ['http_referer' => 'https://app.example.com', 'x_title' => 'Example'],
        ] )
            ->response( [
                'choices' => [['message' => ['content' => 'Hello world']]],
                'usage' => ['total_tokens' => 10],
            ] )
            ->write( 'Say hello', [], ['temperature' => 0.2, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'https://api.aiapi.network/v1/chat/completions', (string) $request->getUri() );
            $this->assertEquals( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );
            $this->assertEquals( 'https://app.example.com', $request->getHeaderLine( 'HTTP-Referer' ) );
            $this->assertEquals( 'Example', $request->getHeaderLine( 'X-Title' ) );
            $this->assertEquals( 'deepseek-v4.1-flash', $body['model'] );
            $this->assertEquals( 0.2, $body['temperature'] );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );

        $this->assertEquals( 'Hello world', $response->text() );
    }


    #[DataProvider( 'reasoningEfforts' )]
    public function testWriteWithReasoningEffort( bool $enabled, string $effort ) : void
    {
        $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test'] )
            ->response( ['choices' => [['message' => ['content' => 'Hi']]]] )
            ->withThinkingBudget( 4096 )
            ->withReasoning( $enabled )
            ->ensure( 'write' )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) use ( $effort ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( $effort, $body['reasoning_effort'] );
        } );
    }


    /** @return array<string, array{bool, string}> */
    public static function reasoningEfforts() : array
    {
        return ['disabled' => [false, 'none'], 'budget' => [true, 'medium']];
    }


    public function testWriteWithToolChoice() : void
    {
        $tool = Tools::make( 'ping', 'Returns pong', Schema::for( 'ping' ), fn() => 'pong' );

        $provider = $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'finish_reason' => 'tool_calls',
                    'message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [[
                        'id' => 'call_1',
                        'type' => 'function',
                        'function' => ['name' => 'ping', 'arguments' => '{}'],
                    ]]],
                ]],
            ] );
        $this->response( ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'pong!']]]] );

        $response = $provider->withTools( [$tool] )
            ->withToolChoice( Base::REQUIRED )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $requests = $this->requests();
        $first = json_decode( $requests[0]->getBody()->getContents(), true );
        $second = json_decode( $requests[1]->getBody()->getContents(), true );

        $this->assertEquals( 'required', $first['tool_choice'] );
        $this->assertEquals( 'auto', $second['tool_choice'] );
        $this->assertEquals( 'pong!', $response->text() );
    }


    public function testWriteWithUrl() : void
    {
        $this->prisma( 'text', 'aiapinetwork', ['api_key' => 'test', 'url' => 'https://proxy.example.com/v1/'] )
            ->response( ['choices' => [['message' => ['content' => 'Hi']]]] )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://proxy.example.com/v1/chat/completions', (string) $request->getUri() );
        } );
    }
}
