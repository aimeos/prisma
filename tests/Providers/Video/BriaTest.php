<?php

namespace Tests\Providers\Video;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class BriaTest extends TestCase
{
    use MakesPrismaRequests;

    private const BASE = 'https://engine.prod.bria-api.com/v2/';
    private const VIDEO = 'https://example.com/in.mp4';
    private const ACCEPTED = ['request_id' => 'req-1', 'status_url' => self::BASE . 'status/req-1'];
    private const RESULT = ['status' => 'COMPLETED', 'request_id' => 'req-1', 'result' => ['video_url' => 'https://example.com/out.mp4']];


    public static function operations() : array
    {
        $video = Video::fromUrl( self::VIDEO, 'video/mp4' );

        return [
            'erase' => ['erase', [$video, Video::fromUrl( 'https://example.com/mask.mp4' ), ['auto_trim' => true, 'unknown' => 'x']], 'video/edit/erase', [
                'video' => self::VIDEO, 'mask' => 'https://example.com/mask.mp4', 'auto_trim' => true,
            ]],
            'isolate' => ['isolate', [$video, ['background_color' => 'Green', 'spill_suppression' => 0.5]], 'video/edit/remove_background', [
                'video' => self::VIDEO, 'background_color' => 'Green', 'spill_suppression' => 0.5,
            ]],
            'relocate image' => ['relocate', [$video, Image::fromUrl( 'https://example.com/bg.png' )], 'video/edit/replace_background', [
                'video' => self::VIDEO, 'background_url' => 'https://example.com/bg.png',
            ]],
            'relocate video' => ['relocate', [$video, Video::fromUrl( 'https://example.com/bg.mp4' ), ['preserve_audio' => false]], 'video/edit/replace_background', [
                'video' => self::VIDEO, 'background_url' => 'https://example.com/bg.mp4', 'preserve_audio' => false,
            ]],
            'upscale' => ['upscale', [$video, 4, ['output_container_and_codec' => 'mp4_h265']], 'video/edit/increase_resolution', [
                'video' => self::VIDEO, 'desired_increase' => 4, 'output_container_and_codec' => 'mp4_h265',
            ]],
        ];
    }


    #[DataProvider( 'operations' )]
    public function testRequest( string $method, array $args, string $path, array $body ) : void
    {
        $this->prisma( 'video', 'bria', ['api_key' => 'test'] )->response( self::ACCEPTED, [], 202 );
        $this->response( self::RESULT );

        $response = $this->provider()->ensure( $method )->$method( ...$args );

        $this->assertSame( 'req-1', $response->jobId() );
        $this->assertTrue( $response->ready() );
        $this->assertInstanceOf( Video::class, $response->first() );
        $this->assertSame( 'https://example.com/out.mp4', $response->first()?->url() );
        $this->assertFalse( isset( $response->meta()['video_url'] ) );
        $this->assertSame( 'test', $this->requests()[0]->getHeaderLine( 'api_token' ) );
        $this->assertSame( self::BASE . $path, (string) $this->requests()[0]->getUri() );
        $this->assertSame( $body, json_decode( (string) $this->requests()[0]->getBody(), true ) );
        $this->assertSame( self::BASE . 'status/req-1', (string) $this->requests()[1]->getUri() );
    }


    public function testResume() : void
    {
        $this->prisma( 'video', 'bria', ['api_key' => 'test'] )->response( ['status' => 'IN_PROGRESS', 'request_id' => 'req-1'] );
        $this->response( self::RESULT );

        $response = $this->provider()->ensure( 'resume' )->resume( 'req-1' );

        $this->assertFalse( $response->ready() );
        $this->assertSame( 10, $response->retryAfter() );
        $this->assertTrue( $response->ready() );
        $this->assertSame( 'https://example.com/out.mp4', $response->first()?->url() );
    }


    public function testNoUrl() : void
    {
        $this->prisma( 'video', 'bria', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->isolate( Video::fromBinary( 'MP4', 'video/mp4' ) );
    }


    public function testUpscaleFactor() : void
    {
        $this->prisma( 'video', 'bria', ['api_key' => 'test'] );

        $this->expectException( BadRequestException::class );
        $this->provider()->upscale( Video::fromUrl( self::VIDEO ), 3 );
    }
}
