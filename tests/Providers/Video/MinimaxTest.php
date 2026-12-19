<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PaymentRequiredException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Exceptions\RateLimitException;
use Aimeos\Prisma\Exceptions\UnauthorizedException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MinimaxTest extends TestCase
{
    use MakesPrismaRequests;


    public function testImagine() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task_id' => 'task-1'] );
        $this->response( ['task' => ['id' => 'task-1', 'status' => 'succeeded', 'content' => ['url' => 'https://example.com/video.mp4']]] );

        $response = $this->provider()->imagine( 'prompt' );

        $this->assertSame( 'https://example.com/video.mp4', $response->first()?->url() );
        $this->assertSame( 'task-1', $response->jobId() );

        $requests = $this->requests();
        $this->assertSame( 'POST', $requests[0]->getMethod() );
        $this->assertStringEndsWith( '/v2/video_generation', (string) $requests[0]->getUri() );
        $this->assertSame( 'Bearer test', $requests[0]->getHeaderLine( 'Authorization' ) );
        $this->assertStringEndsWith( '/v2/query/video_generation/task-1', (string) $requests[1]->getUri() );
        $this->assertSame( [
            'model' => 'MiniMax-H3',
            'content' => [['type' => 'text', 'text' => 'prompt']],
            'resolution' => '768P',
            'duration' => 6,
            'ratio' => '16:9',
        ], json_decode( (string) $requests[0]->getBody(), true ) );
    }


    public function testImagineOptions() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task_id' => 'task-1'] );

        $this->provider()->model( 'MiniMax-H3-Max' )->imagine( 'prompt', [], [
            'aspectRatio' => '9:16',
            'audio' => false,
            'duration' => 10,
            'extra' => ['prompt_expansion_mode' => 'quality'],
            'resolution' => '1080P',
            'seed' => 42,
        ] );

        $this->assertSame( [
            'model' => 'MiniMax-H3-Max',
            'content' => [['type' => 'text', 'text' => 'prompt']],
            'resolution' => '1080P',
            'duration' => 10,
            'ratio' => '9:16',
            'generate_audio' => false,
            'extra' => ['prompt_expansion_mode' => 'quality'],
        ], json_decode( (string) $this->requests()[0]->getBody(), true ) );
    }


    public function testImagineFramesDropReferences() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task_id' => 'task-1'] );

        $this->provider()->imagine( 'prompt', [
            'start' => Image::fromUrl( 'https://example.com/start.png', 'image/png' ),
            'end' => Image::fromUrl( 'https://example.com/end.png', 'image/png' ),
            'references' => [Image::fromUrl( 'https://example.com/reference.png', 'image/png' )],
        ] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( [
            ['type' => 'text', 'text' => 'prompt'],
            ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/start.png'], 'role' => 'first_frame'],
            ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/end.png'], 'role' => 'last_frame'],
        ], $body['content'] );
        $this->assertArrayNotHasKey( 'ratio', $body );
    }


    public function testImagineOrphanedEndFrame() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task_id' => 'task-1'] );

        $this->provider()->imagine( 'prompt', [
            'end' => Image::fromUrl( 'https://example.com/end.png', 'image/png' ),
        ] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( [['type' => 'text', 'text' => 'prompt']], $body['content'] );
        $this->assertSame( '16:9', $body['ratio'] );
    }


    public function testImagineReferences() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task_id' => 'task-1'] );

        $this->provider()->imagine( 'prompt', [
            'references' => [
                Image::fromUrl( 'https://example.com/reference.png', 'image/png' ),
                Video::fromUrl( 'https://example.com/reference.mp4', 'video/mp4' ),
                Audio::fromUrl( 'https://example.com/reference.mp3', 'audio/mpeg' ),
                'invalid',
            ],
        ] );

        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( 'MiniMax-H3', $body['model'] );
        $this->assertSame( [
            ['type' => 'text', 'text' => 'prompt'],
            ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/reference.png'], 'role' => 'reference_image'],
            ['type' => 'video_url', 'video_url' => ['url' => 'https://example.com/reference.mp4'], 'role' => 'reference_video'],
            ['type' => 'audio_url', 'audio_url' => ['url' => 'https://example.com/reference.mp3'], 'role' => 'reference_audio'],
        ], $body['content'] );
        $this->assertArrayNotHasKey( 'ratio', $body );
    }


    #[TestWith( [400, BadRequestException::class] )]
    #[TestWith( [401, UnauthorizedException::class] )]
    #[TestWith( [402, PaymentRequiredException::class] )]
    #[TestWith( [422, BadRequestException::class] )]
    #[TestWith( [429, RateLimitException::class] )]
    #[TestWith( [500, PrismaException::class] )]
    public function testImagineError( int $status, string $exception ) : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )->response( [
            'type' => 'error',
            'error' => ['type' => 'bad_request_error', 'message' => 'invalid params', 'http_code' => (string) $status],
            'request_id' => 'req-1',
        ], [], $status );

        try {
            $this->provider()->imagine( 'prompt' );
            $this->fail( 'Exception expected' );
        } catch( PrismaException $e ) {
            $this->assertInstanceOf( $exception, $e );
            $this->assertNotInstanceOf( FailedException::class, $e );
            $this->assertSame( 'invalid params', $e->getMessage() );
        }
    }


    public function testImagineNoTaskId() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )->response( [] );

        $this->expectException( FailedException::class );
        $this->provider()->imagine( 'prompt' );
    }


    public function testPollCancelled() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task' => ['id' => 'task-1', 'status' => 'cancelled']] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'cancelled' );
        $this->provider()->resume( 'task-1' )->ready();
    }


    public function testPollFailed() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )->response( ['task' => [
            'id' => 'task-1',
            'status' => 'failed',
            'error' => ['code' => '1026', 'message' => 'video description contains sensitive content'],
        ]] );

        $this->expectException( FailedException::class );
        $this->expectExceptionMessage( 'video description contains sensitive content' );
        $this->provider()->resume( 'task-1' )->ready();
    }


    public function testPollMissingUrl() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] )
            ->response( ['task' => ['id' => 'task-1', 'status' => 'succeeded', 'content' => []]] );

        $this->expectException( FailedException::class );
        $this->provider()->resume( 'task-1' )->ready();
    }


    public function testPollRateLimited() : void
    {
        $prisma = $this->prisma( 'video', 'minimax', ['api_key' => 'test'] );
        $prisma->response( ['error' => ['message' => 'rate limit']], ['Retry-After' => '10'], 429 );
        $prisma->response( ['task' => ['id' => 'task-1', 'status' => 'succeeded', 'content' => ['url' => 'https://example.com/video.mp4']]] );

        $response = $this->provider()->resume( 'task-1' );

        try {
            $response->ready();
            $this->fail( 'RateLimitException expected' );
        } catch( RateLimitException $e ) {
            $this->assertSame( 'rate limit', $e->getMessage() );
            $this->assertSame( 10, $e->retryAfter() );
        }

        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://example.com/video.mp4', $response->first()?->url() );
        $this->assertSame( 'succeeded', $response->meta()['status'] ?? null );
    }


    public function testResumeInvalidJobId() : void
    {
        $this->prisma( 'video', 'minimax', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->resume( '..' );
    }
}
