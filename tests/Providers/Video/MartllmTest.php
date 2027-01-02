<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Responses\FileResponse;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MartllmTest extends TestCase
{
    use MakesPrismaRequests;

    // file headers the mime type is detected from
    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";
    private const WEBM = "\x1a\x45\xdf\xa3\x87\x42\x82\x84webm";


    public function testImagine() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'queued'], [], 202 );
        $this->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'running', 'progress' => 0.5], [], 202 );
        $this->response( [
            'id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', 'status' => 'succeeded', 'usage' => ['cost_usd' => 0.149],
            'results' => [['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000001/0']],
        ] );
        $this->response( self::MP4 );

        $response = $this->provider()->ensure( 'imagine' )->imagine( 'Lake', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromBinary( 'END', 'image/png' ),
        ], ['duration' => 5.4, 'aspectRatio' => '16:9', 'audio' => true, 'resolution' => '480p', 'fps' => 24] );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 0.5, $response->meta()['progress'] );
        $this->assertSame( 10, $response->retryAfter() );
        $this->assertTrue( $response->ready() );
        $this->assertSame( '0b1f7c2e-4d3a-4e5b-9c6d-000000000001', $response->jobId() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( self::MP4, $response->binary() );
        $this->assertSame( 'video/mp4', $response->mimeType() );
        $this->assertSame( 0.149, $response->usage()->used() );

        $requests = $this->requests();
        $this->assertSame( 'https://api.martllm.com/v1/video/generations', (string) $requests[0]->getUri() );
        $this->assertNotEmpty( $requests[0]->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( [
            'model' => 'alibaba/happy-wan/text-to-video', 'prompt' => 'Lake',
            'audio' => true, 'resolution' => '480p', 'duration_seconds' => 5, 'aspect_ratio' => '16:9',
            'image_url' => 'https://example.com/start.png',
            'end_image_url' => 'data:image/png;base64,' . base64_encode( 'END' ),
        ], json_decode( (string) $requests[0]->getBody(), true ) );
        $this->assertSame( 'https://api.martllm.com/v1/video/generations/0b1f7c2e-4d3a-4e5b-9c6d-000000000001', (string) $requests[1]->getUri() );
        $this->assertSame( 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000001/0', (string) $requests[3]->getUri() );
        $this->assertSame( 'Bearer test', $requests[3]->getHeaderLine( 'Authorization' ) );
        $this->assertNotNull( $this->requested( fn( $request, $options ) => str_contains( (string) $request->getUri(), '/media/artifacts/' )
            && ( $options['allow_redirects'] ?? null ) === false ) );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000002', 'status' => 'queued'], [], 202 );

        $this->provider()->model( 'kling/kling-o1' )->imagine( 'Lake', [
            'references' => [Video::fromUrl( 'https://example.com/clip.mp4' ), Image::fromUrl( 'https://example.com/ref.png' )],
        ] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'kling/kling-o1', $body['model'] );
        $this->assertSame( ['https://example.com/ref.png'], $body['input_images'] );
        $this->assertArrayNotHasKey( 'image_url', $body );
    }


    public function testResumeCustomUrl() : void
    {
        $id = '0b1f7c2e-4d3a-4e5b-9c6d-000000000003';

        $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'url' => 'https://gateway.example.com/martllm/v1'] )
            ->response( ['id' => $id, 'status' => 'succeeded', 'results' => [
                ['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/' . $id . '/0'],
                ['artifact_index' => 1, 'url' => 'https://api.martllm.com/v1/media/artifacts/' . $id . '/1'],
            ]] );
        $this->response( self::MP4 );
        $this->response( self::WEBM );

        $response = $this->provider()->resume( $id );

        $this->assertTrue( $response->ready() );
        $this->assertSame( [self::MP4, self::WEBM], array_map( fn( $file ) => $file->binary(), $response->files() ) );
        $this->assertSame( ['video/mp4', 'video/webm'], array_map( fn( $file ) => $file->mimeType(), $response->files() ) );

        // the API key is only sent to the configured host
        $requests = $this->requests();
        $this->assertCount( 3, $requests );
        $this->assertSame( 'https://gateway.example.com/martllm/v1/media/artifacts/' . $id . '/0', (string) $requests[1]->getUri() );
        $this->assertSame( 'https://gateway.example.com/martllm/v1/media/artifacts/' . $id . '/1', (string) $requests[2]->getUri() );
    }


    public function testResumeIncompleteFile() : void
    {
        $job = ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]];
        $headers = ['Content-Type' => 'video/mp4', 'Content-Length' => (string) strlen( self::MP4 )];

        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( $job );
        $this->response( substr( self::MP4, 0, -1 ), $headers );
        $this->response( $job );
        $this->response( self::MP4, $headers );

        try {
            $this->provider()->resume( 'job' )->ready();
            $this->fail( 'No exception for an incomplete video' );
        } catch( PrismaException $e ) {
            // the job hasn't failed, so the video can be downloaded again
            $this->assertNotInstanceOf( FailedException::class, $e );
            $this->assertSame( 'File download is incomplete', $e->getMessage() );
        }

        $this->assertSame( self::MP4, $this->provider()->resume( 'job' )->binary() );
    }


    public function testResumeLargeFile() : void
    {
        $size = 24 * 1024 * 1024;
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $this->response( ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]] );
        $this->response( str_repeat( 'x', $size ), ['Content-Type' => 'video/mp4'] );

        $before = memory_get_usage();
        $stream = $provider->resume( 'job' )->stream();

        // the mock handler keeps the response in memory, but the video must not be kept there too
        $this->assertLessThan( 8 * 1024 * 1024, memory_get_usage() - $before );
        $this->assertSame( $size, fstat( $stream )['size'] );
        $this->assertSame( 0, ftell( $stream ) );
    }


    public function testResumeKeepsFinishedFiles() : void
    {
        $job = ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0], ['artifact_index' => 1]]];
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( $job );
        $this->response( self::MP4 );
        $this->response( 'Service unavailable', [], 503 );
        $this->response( $job );
        $this->response( self::WEBM );

        $response = $this->provider()->resume( 'job' );

        try {
            $response->ready();
            $this->fail( 'No exception for the failed download' );
        } catch( PrismaException $e ) {
            $this->assertNotInstanceOf( FailedException::class, $e );
        }

        $this->assertTrue( $response->ready() );
        $this->assertSame( [self::MP4, self::WEBM], array_map( fn( $file ) => $file->binary(), $response->files() ) );
        $this->assertSame( ['job', '0', '1', 'job', '1'], array_map( fn( $request ) => basename( $request->getUri()->getPath() ), $this->requests() ) );
    }


    #[TestWith( [['cost_usd' => null, 'cost_pending' => true], 0.15] )]
    #[TestWith( [['cost_usd' => 0.2], 0.2] )]
    #[TestWith( [['cost_usd' => 0], 0.0] )]
    public function testResumeCost( array $usage, float $cost ) : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( [
            'id' => 'job', 'status' => 'succeeded', 'estimated_cost_usd' => 0.15, 'usage' => $usage, 'results' => [['artifact_index' => 0]]
        ] );
        $this->response( self::MP4 );

        $response = $this->provider()->resume( 'job' );

        $this->assertTrue( $response->ready() );
        $this->assertSame( $cost, $response->usage()->used() );
        $this->assertSame( $usage['cost_pending'] ?? null, $response->usage()['cost_pending'] ?? null );
    }


    #[TestWith( ['https://api.martllm.com/v1', 'https://93.184.215.14/video.mp4?sig=1', []] )]
    #[TestWith( ['https://api.martllm.com/v1', '/files/video.mp4?sig=1', ['Bearer test', 'secret']] )]
    #[TestWith( ['http://gateway.example.com/v1', 'http://storage.example.com/video.mp4?sig=1', []] )]
    public function testResumeRedirect( string $base, string $url, array $sent ) : void
    {
        $handler = new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 302, ['Location' => $url], 'Found' ),
            new Response( 200, [], self::MP4 ),
        ] );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'url' => $base] )->provider();
        $response = $provider->withClientHandler( HandlerStack::create( $handler ) )
            ->withClientOptions( ['headers' => ['X-Gateway-Key' => 'secret'], 'query' => ['tenant' => '1']] )
            ->resume( 'job' );

        $this->assertSame( self::MP4, $response->binary() );

        // credentials are only sent to the host of the API
        $request = $handler->getLastRequest();
        $this->assertStringEndsWith( $url, (string) $request->getUri() );
        $this->assertSame( $sent, array_merge( $request->getHeader( 'Authorization' ), $request->getHeader( 'X-Gateway-Key' ) ) );
    }


    #[TestWith( [200, ['Content-Type' => 'video/mp4'], 'File download is incomplete'] )]
    #[TestWith( [302, ['Location' => 'https://:80:x/'], 'Unable to parse URI'] )]
    #[TestWith( [200, ['Content-Type' => 'text/html; charset=utf-8'], 'returned "text/html" instead of a video', '<html>Login</html>'] )]
    #[TestWith( [200, ['Content-Type' => 'application/json'], 'returned "application/json" instead of a video', '{"error": "busy"}'] )]
    #[TestWith( [200, ['Content-Type' => 'application/problem+json'], 'returned "application/problem+json" instead of a video', '{}'] )]
    public function testResumeTemporaryError( int $status, array $headers, string $message, string $body = '' ) : void
    {
        $job = ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]];
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( $job );
        $this->response( $body, $headers, $status );
        $this->response( $job );
        $this->response( self::MP4 );

        $response = $this->provider()->resume( 'job' );

        try {
            $response->ready();
            $this->fail( 'No exception: ' . $message );
        } catch( PrismaException $e ) {
            $this->assertNotInstanceOf( FailedException::class, $e );
            $this->assertStringContainsString( $message, $e->getMessage() );
        }

        // the job can be polled again
        $this->assertSame( self::MP4, $response->binary() );
    }


    public function testResumeReplacedBody() : void
    {
        // like curl and a logging middleware, but the mock handler would keep a reference to the sink
        $middleware = fn( $handler ) => function( $request, $options ) use ( $handler ) {
            if( !str_contains( (string) $request->getUri(), '/artifacts/' ) ) {
                return $handler( $request, $options );
            }

            $options['sink']->write( self::MP4 );
            return Create::promiseFor( new Response( 200, [], self::MP4 ) );
        };

        $this->assertSame( self::MP4, $this->resumeWith( $middleware )->binary() );
    }


    #[TestWith( [600, null] )]
    #[TestWith( [601, 'maximum allowed size of 600 bytes'] )]
    public function testResumeCachedFile( int $size, ?string $error ) : void
    {
        // answers without using the sink
        $middleware = fn( $handler ) => fn( $request, $options ) => str_contains( (string) $request->getUri(), '/artifacts/' )
            ? Create::promiseFor( new Response( 200, ['Content-Type' => 'video/mp4'], str_repeat( 'x', $size ) ) )
            : $handler( $request, $options );

        $stack = HandlerStack::create( new MockHandler() );
        $stack->push( $middleware );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()->withClientHandler( $stack );

        if( $error )
        {
            $this->expectException( FailedException::class );
            $this->expectExceptionMessage( $error );
        }

        [$file] = ( fn() => $this->fetchFile( 'media/artifacts/job/0', 600 ) )->bindTo( $provider, $provider )();
        $this->assertSame( str_repeat( 'x', $size ), stream_get_contents( $file ) );
        $this->assertSame( str_repeat( 'x', $size ), $this->resumeWith( $middleware )->binary() );
    }


    public function testResumeReplacedError() : void
    {
        $stack = HandlerStack::create( new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 503, [], 'Service unavailable, please try again later' ),
        ] ) );
        $stack->push( Middleware::mapResponse( fn( $response ) => $response->getStatusCode() === 503 ? new Response( 200, [], self::MP4 ) : $response ) );

        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()->withClientHandler( $stack );

        // the error page must not be returned as video
        $this->assertSame( self::MP4, $provider->resume( 'job' )->binary() );
    }


    public function testResumeUnlimited() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]] );
        $this->response( self::MP4 );

        $this->assertSame( self::MP4, $this->provider()->withMaxResponseSize( PHP_INT_MAX )->resume( 'job' )->binary() );
    }


    public function testResumeRedirectCredentials() : void
    {
        $handler = new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 302, ['Location' => 'https://93.184.215.14/video.mp4'] ),
            new Response( 302, ['Location' => '/moved.mp4'] ),
            new Response( 200, [], self::MP4 ),
        ] );
        $stack = HandlerStack::create( $handler );
        $stack->push( Middleware::mapRequest( fn( $request ) => $request->withHeader( 'X-Gateway-Key', 'secret' ) ) );

        $response = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()
            ->withClientHandler( $stack )
            ->withClientOptions( [
                'auth' => ['user', 'secret'], 'cert' => '/secret.pem', 'verify' => '/ca.pem', 'connect_timeout' => 5,
                'curl' => [CURLOPT_COOKIE => 'secret', CURLOPT_USERNAME => 'secret', CURLOPT_LOW_SPEED_TIME => 90],
            ] )
            ->resume( 'job' );

        $this->assertSame( self::MP4, $response->binary() );

        $options = $handler->getLastOptions();
        $this->assertSame( 'https://93.184.215.14/moved.mp4', (string) $handler->getLastRequest()->getUri() );
        $this->assertStringNotContainsString( 'secret', (string) json_encode( [$handler->getLastRequest()->getHeaders(), $options] ) );
        $this->assertSame( ['/ca.pem', 5, 600], [$options['verify'], $options['connect_timeout'], $options['timeout']] );
        $this->assertSame( 90, $options['curl'][CURLOPT_LOW_SPEED_TIME] );
        $this->assertSame( 1024, $options['curl'][CURLOPT_LOW_SPEED_LIMIT] );
    }


    public function testResumeRedirectLoop() : void
    {
        $handler = new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            ...array_fill( 0, 5, new Response( 302, ['Location' => '/v1/loop'] ) ),
        ] );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $response = $provider->withClientHandler( HandlerStack::create( $handler ) )->resume( 'job' );

        try {
            $response->ready();
            $this->fail( 'No exception for a redirect loop' );
        } catch( PrismaException $e ) {
            $this->assertStringContainsString( 'Too many redirects', $e->getMessage() );
            $this->assertCount( 1, $handler );
        }
    }


    #[TestWith( ['http://93.184.215.14/video.mp4'] )]
    #[TestWith( ['https://127.0.0.1/video.mp4'] )]
    public function testResumeRedirectRefused( string $url ) : void
    {
        $handler = new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 302, ['Location' => $url] ),
            new Response( 200, [], self::MP4 ),
        ] );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $response = $provider->withInternalHosts( false )->withClientHandler( HandlerStack::create( $handler ) )->resume( 'job' );

        try {
            $response->ready();
            $this->fail( 'No exception for ' . $url );
        } catch( PrismaException $e ) {
            $this->assertCount( 1, $handler );
        }
    }


    #[TestWith( [[], 600, [CURLOPT_LOW_SPEED_LIMIT => 1024, CURLOPT_LOW_SPEED_TIME => 60]] )]
    #[TestWith( [['timeout' => 0], 0, [CURLOPT_LOW_SPEED_LIMIT => 1024, CURLOPT_LOW_SPEED_TIME => 60]] )]
    #[TestWith( [
        ['timeout' => 3000, 'curl' => [CURLOPT_INTERFACE => 'eth1', CURLOPT_LOW_SPEED_TIME => 90]], 3000,
        [CURLOPT_INTERFACE => 'eth1', CURLOPT_LOW_SPEED_TIME => 90, CURLOPT_LOW_SPEED_LIMIT => 1024]
    ] )]
    public function testResumeClientOptions( array $options, int $timeout, array $curl ) : void
    {
        $handler = new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 200, [], self::MP4 ),
        ] );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $provider->withClientHandler( HandlerStack::create( $handler ) )->withClientOptions( $options )->resume( 'job' )->ready();

        $this->assertSame( $timeout, $handler->getLastOptions()['timeout'] );
        $this->assertEquals( $curl, array_intersect_key( $handler->getLastOptions()['curl'], $curl ) );
    }


    public function testFileErrorDoesNotContainUrlSecrets() : void
    {
        // redirected to a signed URL whose download fails
        $url = 'https://8.8.8.8/video.mp4?sig=secret';
        $stack = HandlerStack::create( fn( $request ) => $request->getUri()->getHost() === '8.8.8.8'
            ? Create::rejectionFor( new ConnectException( 'cURL error 28: Timeout for ' . $request->getUri(), $request ) )
            : Create::promiseFor( new Response( 302, ['Location' => $url] ) )
        );
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()->withClientHandler( $stack )->withClientRetry( 0 );

        try {
            ( fn() => $this->fetchFile( 'media/artifacts/job/0', 600 ) )->bindTo( $provider, $provider )();
            $this->fail( 'No exception thrown' );
        } catch( PrismaException $e ) {
            $this->assertSame( 'File download failed: cURL error 28: Timeout for https://8.8.8.8/video.mp4', $e->getMessage() );
            $this->assertNull( $e->getPrevious() );
        }
    }


    public function testResumeMaxSize() : void
    {
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider();
        $this->response( str_repeat( 'x', 1000 ) );
        $this->response( str_repeat( 'x', 1001 ) );

        // the higher limit for videos doesn't apply to JSON responses
        $this->assertSame( 64 * 1024 * 1024, ( fn() => $this->maxResponseSize() )->call( $provider ) );

        $fetch = ( fn() => $this->fetchFile( 'media/artifacts/job/0', 1000 ) )->bindTo( $provider, $provider );
        $this->assertSame( 1000, strlen( (string) stream_get_contents( $fetch()[0] ) ) );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'maximum allowed size of 1000 bytes' );
        $fetch();
    }


    public function testResumeMimeType() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0], ['artifact_index' => 1]]] );
        $this->response( 'unknown', ['Content-Type' => 'video/mp4; codecs="hvc1"'] );
        $this->response( self::WEBM, ['Content-Type' => 'application/octet-stream'] );

        $files = $this->provider()->resume( 'job' )->files();

        $this->assertSame( ['video/mp4', 'video/webm'], array_map( fn( $file ) => $file->mimeType(), $files ) );
    }


    #[TestWith( ['isom'] )]
    #[TestWith( ['hvc1'] )]
    #[TestWith( ['av01'] )]
    public function testResumeMimeTypeUnknown( string $brand ) : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => 'job', 'status' => 'succeeded', 'results' => [['artifact_index' => 0]]] );
        $this->response( "\0\0\0\x18ftyp" . $brand . "\0\0\0\0" . $brand . "isom\0\0\0\x08mdat", ['Content-Type' => 'application/octet-stream'] );

        $this->assertSame( 'video/mp4', $this->provider()->resume( 'job' )->mimeType() );
    }


    public function testResumeRetriedFile() : void
    {
        $provider = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()->withClientRetry( 2, 0 );
        $this->response( ['id' => 'job', 'status' => 'succeeded', 'usage' => ['cost_usd' => 0.1], 'results' => [['artifact_index' => 0]]] );
        $this->response( 'Service unavailable', [], 503 );
        $this->response( self::MP4 );

        $response = $provider->resume( 'job' );

        // the error of the first attempt isn't part of the video
        $this->assertSame( self::MP4, $response->binary() );
        $this->assertSame( 0.1, $response->usage()->used() );
    }


    public function testResumeTimeout() : void
    {
        $prisma = $this->prisma( 'video', 'martllm', ['api_key' => 'test'] );
        $provider = $prisma->provider();
        $error = new ConnectException( 'cURL error 28: Operation too slow', new Request( 'GET', 'https://api.martllm.com' ) );
        $job = fn() => new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' );
        $provider->withClientHandler( HandlerStack::create( new MockHandler( [$job(), $error, $job(), new Response( 200, [], self::MP4 )] ) ) );

        $response = $provider->resume( 'job' );

        try {
            $response->ready();
            $this->fail( 'No exception for a stalled download' );
        } catch( PrismaException $e ) {
            $this->assertNotInstanceOf( FailedException::class, $e );
            $this->assertStringContainsString( 'Operation too slow', $e->getMessage() );
        }

        // the job can be polled again
        $this->assertSame( self::MP4, $response->binary() );
    }


    public function testResumeNoFile() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->response( ['status' => 'succeeded', 'results' => []] );

        $this->expectException( FailedException::class );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000008' )->ready();
    }


    public function testResumeFailed() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000004', 'status' => 'failed', 'error' => ['message' => 'max_cost_too_low']] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'max_cost_too_low' );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000004' )->ready();
    }


    public function testResumeExpiredFile() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )
            ->response( ['id' => '0b1f7c2e-4d3a-4e5b-9c6d-000000000005', 'status' => 'succeeded', 'results' => [['artifact_index' => 0, 'url' => 'https://api.martllm.com/v1/media/artifacts/0b1f7c2e-4d3a-4e5b-9c6d-000000000005/0']]] );
        $this->response( ['error' => ['message' => 'artifact_expired']], [], 404 );

        $this->expectException( FailedException::class );
        $this->provider()->resume( '0b1f7c2e-4d3a-4e5b-9c6d-000000000005' )->ready();
    }


    public function testPollTimeout() : void
    {
        $this->prisma( 'video', 'martllm', ['api_key' => 'test'] );
        $this->assertSame( 3600, ( fn() => $this->pollTimeout )->call( $this->provider() ) );

        $this->prisma( 'video', 'martllm', ['api_key' => 'test', 'poll_timeout' => 60] );
        $this->assertSame( 60, ( fn() => $this->pollTimeout )->call( $this->provider() ) );
    }


    private function resumeWith( callable $middleware ) : FileResponse
    {
        $stack = HandlerStack::create( new MockHandler( [
            new Response( 200, [], '{"id": "job", "status": "succeeded", "results": [{"artifact_index": 0}]}' ),
            new Response( 200, [], self::MP4 ),
        ] ) );
        $stack->push( $middleware );

        return $this->prisma( 'video', 'martllm', ['api_key' => 'test'] )->provider()->withClientHandler( $stack )->resume( 'job' );
    }
}
