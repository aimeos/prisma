<?php

namespace Tests\Providers;

use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Tools;
use Aimeos\Prisma\Schema\Schema;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\NotImplementedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;


class BaseTest extends TestCase
{
    public function testCallThrowsNotImplementedException() : void
    {
        $provider = $this->provider();
        $this->expectException( NotImplementedException::class );
        $provider->nonExistentMethod();
    }


    public function testEnsureThrowsForUnimplemented() : void
    {
        $provider = $this->provider();
        $this->expectException( NotImplementedException::class );
        $provider->ensure( 'nonExistent' );
    }


    public function testHasReturnsFalseForUnimplemented() : void
    {
        $provider = $this->provider();
        $this->assertFalse( $provider->has( 'nonExistent' ) );
    }


    public function testHasReturnsFalseForProviderContract() : void
    {
        $provider = $this->provider();

        // interface_exists() and instanceof ignore the case, so the contract name does too
        $this->assertFalse( $provider->has( 'provider' ) );
        $this->assertFalse( $provider->has( 'PROVIDER' ) );
    }


    public function testHttpsUrl() : void
    {
        $httpsUrl = fn( File $file ) => $this->httpsUrl( $file );

        $this->assertSame( 'https://example.com/a.png', $httpsUrl->call( $this->provider(), Image::fromUrl( 'https://example.com/a.png' ) ) );

        foreach( [Image::fromUrl( 'http://example.com/a.png' ), Image::fromBinary( 'PNG' )] as $file )
        {
            try {
                $httpsUrl->call( $this->provider(), $file );
                $this->fail( 'BadRequestException expected' );
            } catch( BadRequestException $e ) {
                $this->assertSame( 'Input files must be public HTTPS URLs', $e->getMessage() );
            }
        }
    }


    public function testBinaryResponse() : void
    {
        $binary = fn( Response $response, ?string $mimeType = null ) => $this->binaryResponse( $response, $mimeType );

        $response = $binary->call( $this->provider(), new Response( 200, ['Content-Type' => 'audio/wav'], 'data' ), 'audio/mpeg' );
        $this->assertSame( 'data', $response->binary() );
        $this->assertSame( 'audio/wav', $response->mimeType() );
        $this->assertSame( 'audio/mpeg', $binary->call( $this->provider(), new Response( 200, [], 'data' ), 'audio/mpeg' )->mimeType() );
        $this->assertSame( 'text/plain', $binary->call( $this->provider(), new Response( 200, [], 'data' ) )->mimeType() );

        $this->expectException( BadRequestException::class );
        $binary->call( $this->provider(), new Response( 400, [], 'data' ) );
    }


    public function testBinaryResponseLimit() : void
    {
        $binary = fn( Response $response ) => $this->binaryResponse( $response );
        $provider = $this->provider()->withMaxResponseSize( 4 );
        $this->assertSame( 'data', $binary->call( $provider, new Response( 200, [], 'data' ) )->binary() );

        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'maximum allowed size of 4 bytes' );
        $binary->call( $provider, new Response( 200, [], 'data!' ) );
    }


    public function testJson() : void
    {
        $json = fn( Response $response ) => $this->json( $response );
        $this->assertSame( ['id' => 1], $json->call( $this->provider(), new Response( 200, [], '{"id":1}' ) ) );

        // the status decides about the exception even if the body is valid JSON
        $this->expectException( BadRequestException::class );
        $this->expectExceptionMessage( 'refused' );
        $json->call( $this->provider(), new Response( 400, [], '{"message":"refused"}' ) );
    }


    public function testApiKey() : void
    {
        $apiKey = fn( array $config ) => $this->apiKey( $config );
        $this->assertSame( 'test', $apiKey->call( $this->provider(), ['api_key' => 'test'] ) );

        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'No API key' );
        $apiKey->call( $this->provider(), [] );
    }


    #[TestWith( [null, [], 'No Test job ID in response'] )]
    #[TestWith( ['', ['error' => ['message' => 'refused']], 'refused'] )]
    #[TestWith( [42, ['message' => 'invalid'], 'invalid'] )]
    public function testNewJobIdMissing( mixed $id, array $data, string $message ) : void
    {
        $newJobId = fn( mixed $id, array $data ) => $this->newJobId( $id, $data, 'Test' );
        $this->assertSame( 'job-1', $newJobId->call( $this->provider(), 'job-1', $data ) );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( $message );
        $newJobId->call( $this->provider(), $id, $data );
    }


    public function testRefs() : void
    {
        $refs = fn( array $media, string $class = File::class ) => $this->refs( $media, $class );
        $image = Image::fromBinary( 'PNG' );
        $audio = Audio::fromBinary( 'MP3' );
        $media = ['references' => ['a' => 'invalid', 'b' => $audio, 'c' => $image]];

        $this->assertSame( [$audio, $image], $refs->call( $this->provider(), $media ) );
        $this->assertSame( [$image], $refs->call( $this->provider(), $media, Image::class ) );
        $this->assertSame( [], $refs->call( $this->provider(), [] ) );
        $this->assertSame( [], $refs->call( $this->provider(), ['references' => $image] ) );
    }


    public function testUris() : void
    {
        $uris = fn( array $files ) => $this->uris( $files );
        $files = ['a' => Image::fromUrl( 'https://example.com/a.png' ), 'b' => Image::fromBinary( 'PNG', 'image/png' )];

        $this->assertSame( ['https://example.com/a.png', 'data:image/png;base64,' . base64_encode( 'PNG' )], $uris->call( $this->provider(), $files ) );
    }


    public function testUrls() : void
    {
        $urls = fn( array $files ) => $this->urls( $files );
        $files = ['a' => Image::fromUrl( 'https://example.com/a.png' ), 'b' => Image::fromUrl( 'https://example.com/b.png' )];

        $this->assertSame( ['https://example.com/a.png', 'https://example.com/b.png'], $urls->call( $this->provider(), $files ) );
    }


    public function testModel() : void
    {
        $provider = $this->provider();
        $result = $provider->model( 'gpt-4' );

        $this->assertSame( $provider, $result );
        $this->assertEquals( 'gpt-4', $provider->getModelName() );
    }


    public function testModelNameDefault() : void
    {
        $provider = $this->provider();
        $this->assertEquals( 'default-model', $provider->getModelName( 'default-model' ) );
    }


    public function testModelNameOverridesDefault() : void
    {
        $provider = $this->provider();
        $provider->model( 'custom-model' );
        $this->assertEquals( 'custom-model', $provider->getModelName( 'default-model' ) );
    }


    public function testModelNull() : void
    {
        $provider = $this->provider();
        $provider->model( null );

        $this->assertNull( $provider->getModelName() );
    }


    public function testWithClientHandler() : void
    {
        $provider = $this->provider();
        $stack = \GuzzleHttp\HandlerStack::create();
        $result = $provider->withClientHandler( $stack );
        $this->assertSame( $provider, $result );
    }


    public function testWithClientOptions() : void
    {
        $provider = $this->provider();
        $result = $provider->withClientOptions( ['timeout' => 30] );
        $this->assertSame( $provider, $result );
    }


    public function testWithClientRetry() : void
    {
        $provider = $this->provider();
        $result = $provider->withClientRetry( 3, 200 );
        $this->assertSame( $provider, $result );
    }


    public function testWithClientRetryClosure() : void
    {
        $provider = $this->provider();
        $result = $provider->withClientRetry( 3, fn( $attempt, $response ) => $attempt * 100 );
        $this->assertSame( $provider, $result );
    }


    public function testWithClientRetryWhen() : void
    {
        $provider = $this->provider();
        $result = $provider->withClientRetry( 3, 100, fn( $response, $attempt ) => true );
        $this->assertSame( $provider, $result );
    }


    public function testWithSystemPrompt() : void
    {
        $provider = $this->provider();
        $result = $provider->withSystemPrompt( 'You are helpful' );

        $this->assertSame( $provider, $result );
        $this->assertEquals( 'You are helpful', $provider->getSystemPrompt() );
    }


    public function testWithSystemPromptNull() : void
    {
        $provider = $this->provider();
        $provider->withSystemPrompt( 'test' );
        $provider->withSystemPrompt( null );

        $this->assertNull( $provider->getSystemPrompt() );
    }


    public function testWithTools() : void
    {
        $provider = $this->provider();
        $tool1 = Tools::make( 'tool1', 'First tool', Schema::fromArray( 'tool1', ['type' => 'object'] ), fn() => '' );
        $tool2 = Tools::make( 'tool2', 'Second tool', Schema::fromArray( 'tool2', ['type' => 'object'] ), fn() => '' );

        $result = $provider->withTools( [$tool1, $tool2] );

        $this->assertSame( $provider, $result );
        $tools = $provider->getTools();
        $this->assertCount( 2, $tools );
        $this->assertSame( $tool1, $tools[0] );
        $this->assertSame( $tool2, $tools[1] );
    }


    public function testWithToolsEmpty() : void
    {
        $provider = $this->provider();
        $provider->withTools( [] );

        $this->assertEmpty( $provider->getTools() );
    }


    public function testWithToolsReplacesExisting() : void
    {
        $provider = $this->provider();
        $tool1 = Tools::make( 'tool1', 'First', Schema::fromArray( 'tool1', ['type' => 'object'] ), fn() => '' );
        $tool2 = Tools::make( 'tool2', 'Second', Schema::fromArray( 'tool2', ['type' => 'object'] ), fn() => '' );

        $provider->withTools( [$tool1, $tool2] );
        $provider->withTools( [$tool1] );

        $this->assertCount( 1, $provider->getTools() );
    }


    public function testHasProviderTool() : void
    {
        $provider = $this->provider();
        $tool = Tools::make( 'web_search', 'Search', Schema::fromArray( 'web_search', ['type' => 'object'] ), fn() => '' );

        $this->assertFalse( $provider->hasProviderToolNamed( 'web_search' ) );

        $provider->withTools( [$tool] );
        $this->assertFalse( $provider->hasProviderToolNamed( 'web_search' ) );

        $provider->withTools( [Tools::provider( 'web_search' )] );
        $this->assertTrue( $provider->hasProviderToolNamed( 'web_search' ) );
        $this->assertFalse( $provider->hasProviderToolNamed( 'code_execution' ) );
    }


    public function testPayload() : void
    {
        $result = $this->provider()->getPayload( [
            'bool' => true, 'false' => false, 'int' => 2, 'list' => ['a', null, 'b'], 'map' => ['k' => 'v'], 'null' => null, 'text' => 'x',
        ] );

        $this->assertEquals( [
            ['name' => 'bool', 'contents' => 'true'],
            ['name' => 'false', 'contents' => 'false'],
            ['name' => 'int', 'contents' => '2'],
            ['name' => 'list', 'contents' => 'a'],
            ['name' => 'list', 'contents' => 'b'],
            ['name' => 'map', 'contents' => '{"k":"v"}'],
            ['name' => 'text', 'contents' => 'x'],
        ], $result );
    }


    public function testPayloadFileUrl() : void
    {
        $image = Image::fromUrl( 'http://8.8.8.8/image.png', 'image/png' )
            ->withClientHandler( HandlerStack::create( new MockHandler( [new Response( 200, [], 'PNG' )] ) ) );

        $result = $this->provider()->getPayload( [], ['image' => $image] );

        $this->assertIsResource( $result[0]['contents'] );
        $this->assertEquals( 'PNG', stream_get_contents( $result[0]['contents'] ) );
        $this->assertTrue( $image->urlOnly() );
    }


    public function testPayloadFilename() : void
    {
        $image = Image::fromBinary( 'PNG', 'image/png' )->as( "a\"b\\c\r\nX-Injected: 1.png" );

        $result = $this->provider()->getPayload( [], ['image' => $image] );

        $this->assertEquals( 'a_b_c__X-Injected: 1.png', $result[0]['filename'] );
    }


    public function testPayloadFiles() : void
    {
        $image = Image::fromBinary( 'PNG', 'image/png' );
        $result = $this->provider()->getPayload( [], ['empty' => null, 'image' => $image, 'images' => [$image, $image]] );

        $this->assertEquals( ['image', 'images', 'images'], array_column( $result, 'name' ) );
        $this->assertEquals( 'PNG', $result[1]['contents'] );
        $this->assertEquals( ['Content-Type' => 'image/png'], $result[2]['headers'] );
    }


    #[TestWith( ['not-a-file'] )]
    #[TestWith( [false] )]
    #[TestWith( [''] )]
    public function testPayloadInvalidFile( mixed $file ) : void
    {
        $this->expectException( BadRequestException::class );

        $this->provider()->getPayload( [], ['image' => [$file]] );
    }


    public function testPayloadInvalidJson() : void
    {
        $this->expectException( BadRequestException::class );
        $this->expectExceptionMessage( 'Invalid value for "map"' );

        $this->provider()->getPayload( ['map' => ['k' => "\xB1"]] );
    }


    private function provider() : Base
    {
        return new class( [] ) extends Base {
            public function __construct( array $config ) {}

            public function getSystemPrompt() : ?string { return $this->systemPrompt(); }
            public function getTools() : array { return $this->tools(); }
            public function getModelName( ?string $default = null ) : ?string { return $this->modelName( $default ); }
            public function getPayload( array $options, array $files = [] ) : array { return $this->payload( $options, $files ); }
            public function hasProviderToolNamed( string $name ) : bool { return $this->hasProviderTool( $name ); }
        };
    }
}
