<?php

namespace Tests\Providers;

use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Http\Network;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


/**
 * Input files of unknown type are larger than the beginning fetched for detecting the mime type.
 */
class FileRequestsTest extends TestCase
{
    use MakesPrismaRequests;


    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';


    /**
     * @return array<string, array{string, string, array<string, mixed>, array<string, mixed>, \Closure}>
     */
    public static function providers() : array
    {
        return [
            'data URI' => ['image', 'cohere', ['api_key' => 'test'], ['embeddings' => ['float' => [[0.1]]]], fn( $p, $file ) => $p->vectorize( [$file] )],
            'multipart' => ['image', 'ideogram', ['api_key' => 'test'], ['data' => [['url' => 'https://example.com/a.png']]], fn( $p, $file ) => $p->isolate( $file )],
            'image size' => ['image', 'clipdrop', ['api_key' => 'test'], [], fn( $p, $file ) => $p->upscale( $file, 2 )],
            'inline upload' => ['image', 'fal', ['api_key' => 'test'], ['response_url' => 'https://queue.fal.run/fal-ai/flux/requests/1'], fn( $p, $file ) => $p->imagine( 'Edit', [$file] )],
            'bedrock keyframe' => ['video', 'bedrock', ['api_key' => 'test', 's3_uri' => 's3://bucket/jobs'], ['invocationArn' => 'arn:aws:bedrock:us-east-1:123456789012:async-invoke/abc'], fn( $p, $file ) => $p->model( 'luma.ray-v2:0' )->imagine( 'Cat', ['start' => $file] )],
            'bedrock image' => ['image', 'bedrock', ['api_key' => 'test'], ['embeddings' => [['embedding' => [0.1]]]], fn( $p, $file ) => $p->vectorize( [$file] )],
            'bedrock text' => ['text', 'bedrock', ['api_key' => 'test'], ['output' => ['message' => ['content' => [['text' => 'cat']]]]], fn( $p, $file ) => $p->write( 'Describe', [$file] )],
            'anthropic' => ['text', 'anthropic', ['api_key' => 'test'], ['content' => [['type' => 'text', 'text' => 'cat']]], fn( $p, $file ) => $p->write( 'Describe', [$file] )],
        ];
    }


    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $response
     */
    #[DataProvider( 'providers' )]
    public function testDownloadsFileOnce( string $type, string $name, array $config, array $response, \Closure $call ) : void
    {
        $mock = $this->files( $this->png() );
        $file = Image::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $call( $this->prisma( $type, $name, $config )->response( $response ), $file );

        $this->assertSame( 1, $mock->count() );
        $this->assertSame( '', $mock->getLastRequest()?->getHeaderLine( 'Range' ) );
        $this->assertPrismaRequest( function( $request ) {
            $this->assertMatchesRegularExpression( '#image\\\\?/png|"format":"png"#', (string) $request->getBody() );
        } );
    }


    public function testAdobeDownloadsFileOnce() : void
    {
        $mock = $this->files( $this->png() );
        $file = Image::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->prisma( 'image', 'adobe', ['api_key' => 'test', 'client_id' => 'client'] )
            ->response( ['images' => [['id' => 'upload-1']]] );
        $this->response( ['statusUrl' => 'https://firefly-api.adobe.io/v3/status/job'], [], 202 );

        $this->provider()->repaint( $file, 'Edit' );

        $this->assertSame( 1, $mock->count() );
        $this->assertCount( 2, $this->requests() );
        $this->assertSame( 'image/png', $this->requests()[0]->getHeaderLine( 'Content-Type' ) );
    }


    public function testBedrockDownloadsVideoOnce() : void
    {
        $mock = $this->files( $this->mp4( 70000 ) );
        $file = Video::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->prisma( 'video', 'bedrock', ['api_key' => 'test'] )
            ->response( ['output' => ['message' => ['content' => [['text' => 'cat']]]]] )
            ->describe( $file );

        $this->assertSame( 1, $mock->count() );
        $this->assertPrismaRequest( fn( $request ) => $this->assertStringContainsString( '"format":"mp4"', (string) $request->getBody() ) );
    }


    public function testDeepgramDownloadsFileOnce() : void
    {
        $mock = $this->files( 'RIFF' . pack( 'V', 70036 ) . 'WAVEfmt ' . pack( 'VvvVVvv', 16, 1, 1, 8000, 8000, 1, 8 ) . 'data' . str_repeat( "\0", 70000 ) );
        $file = Audio::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->prisma( 'audio', 'deepgram', ['api_key' => 'test'] )
            ->response( ['results' => ['channels' => [['alternatives' => [['transcript' => 'Hi']]]]]] )
            ->transcribe( $file );

        $this->assertSame( 1, $mock->count() );
        $this->assertPrismaRequest( fn( $request ) => $this->assertSame( 'audio/wav', $request->getHeaderLine( 'Content-Type' ) ) );
    }


    public function testAnthropicDoesNotRequestPublicImages() : void
    {
        $mock = $this->files( $this->png() );

        $this->anthropic( Image::fromUrl( 'https://8.8.8.8/a' ), $mock );

        $this->assertSame( 2, $mock->count() );
        $this->assertPrismaRequest( function( $request ) {
            $block = json_decode( (string) $request->getBody(), true )['messages'][0]['content'][0];
            $this->assertSame( ['type' => 'image', 'source' => ['type' => 'url', 'url' => 'https://8.8.8.8/a']], $block );
        } );
    }


    public function testAnthropicDetectsPublicDocuments() : void
    {
        $mock = $this->files( "%PDF-1.4\n" . str_repeat( 'x', 70000 ) );

        $this->anthropic( File::fromUrl( 'https://8.8.8.8/a' ), $mock );

        $this->assertSame( 1, $mock->count() );
        $this->assertPrismaRequest( function( $request ) {
            $this->assertSame( 'document', json_decode( (string) $request->getBody(), true )['messages'][0]['content'][0]['type'] );
        } );
    }


    public function testGeminiDownloadsLargeFileOnce() : void
    {
        // videos larger than 14 MiB are uploaded
        $mock = $this->files( $this->mp4( 15 * 1024 * 1024 ) );
        $file = Video::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );
        $url = 'https://generativelanguage.googleapis.com/';

        $this->prisma( 'video', 'gemini', ['api_key' => 'test'] )
            ->response( '', ['X-Goog-Upload-URL' => $url . 'upload/v1beta/files?upload_id=1'] );
        $this->response( ['file' => ['name' => 'files/abc', 'uri' => $url . 'v1beta/files/abc', 'state' => 'ACTIVE']] );
        $this->response( ['candidates' => [['content' => ['parts' => [['text' => 'a cat']]]]]] );

        $this->assertSame( 'a cat', $this->provider()->describe( $file )->text() );
        $this->assertSame( 1, $mock->count() );
        $this->assertSame( 'video/mp4', $this->requests()[0]->getHeaderLine( 'X-Goog-Upload-Header-Content-Type' ) );
    }


    public function testLumaDownloadsVideoOnce() : void
    {
        $mock = $this->files( $this->mp4( 70000 ) );
        $file = Video::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->prisma( 'video', 'luma', ['api_key' => 'test'] )
            ->response( ['id' => 'generation-1'], [], 201 )
            ->repaint( $file, 'Add snow' );

        $this->assertSame( 1, $mock->count() );
        $this->assertPrismaRequest( fn( $request ) => $this->assertMatchesRegularExpression( '#"media_type":"video\\\\?/mp4"#', (string) $request->getBody() ) );
    }


    public function testStreamDetectsMimeType() : void
    {
        $mock = $this->files( $png = $this->png() );
        $file = Image::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->assertSame( $png, stream_get_contents( $file->stream() ) );
        $this->assertSame( 'image/png', $file->mimeType() );
        $this->assertSame( 1, $mock->count() );
    }


    public function testStreamKeepsContentOfOtherTypes() : void
    {
        $mock = $this->files( $text = str_repeat( 'text ', 20000 ) );
        $file = Image::fromUrl( 'https://8.8.8.8/a' )->withClientHandler( HandlerStack::create( $mock ) );

        $this->assertSame( $text, stream_get_contents( $file->stream() ) );
        $this->assertSame( 1, $mock->count() );
    }


    private function anthropic( File $file, MockHandler $mock ) : void
    {
        $file->withNetwork( ( new Network() )->withHandler( HandlerStack::create( $mock ) ) );

        $this->prisma( 'text', 'anthropic', ['api_key' => 'test'] )
            ->response( ['content' => [['type' => 'text', 'text' => 'cat']]] )
            ->write( 'Describe', [$file] );
    }


    /**
     * Returns a handler for two requests, so count() is one after a single request.
     */
    private function files( string $content ) : MockHandler
    {
        return new MockHandler( [new Response( 200, [], $content ), new Response( 200, [], $content )] );
    }


    private function mp4( int $bytes ) : string
    {
        return pack( 'N', 24 ) . 'ftypmp42' . pack( 'N', 0 ) . 'mp42isom' . str_repeat( "\0", $bytes );
    }


    private function png() : string
    {
        return base64_decode( self::PNG ) . str_repeat( "\0", 70000 );
    }
}
