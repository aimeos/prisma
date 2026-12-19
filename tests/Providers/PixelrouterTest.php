<?php

namespace Tests\Providers;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class PixelrouterTest extends TestCase
{
    use MakesPrismaRequests;

    private const ID = 'live_11111111-1111-1111-1111-111111111111';


    public function testImage() : void
    {
        $job = ['id' => self::ID, 'sandbox' => false];
        $this->prisma( 'image', 'pixelrouter', ['api_key' => 'pr_live_fixture'] )->response( $job, [], 202 );
        $this->response( $job + ['status' => 'pending'] );
        $this->response( $job + ['status' => 'completed', 'type' => 'image', 'model' => 'test/image',
            'cost_usd' => 0.02, 'output' => 'https://example.org/image.png'] );

        $result = $this->provider()->imagine( 'Lake', [], ['size' => '1920x1080'] );
        $this->assertFalse( $result->ready() );
        $this->assertTrue( $result->ready() );
        $this->assertInstanceOf( Image::class, $result->first() );
        $this->assertSame( 0.02, $result->meta()['cost_usd'] );
        $requests = $this->requests();
        $this->assertNotEmpty( $requests[0]->getHeaderLine( 'Idempotency-Key' ) );
        $this->assertSame( '16:9', json_decode( (string) $requests[0]->getBody(), true )['aspect_ratio'] );
        $this->assertSame( 'GET', $requests[2]->getMethod() );
    }


    public function testVideo() : void
    {
        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'pr_live_fixture'] )->response( ['id' => self::ID] );
        $frame = Image::fromUrl( 'https://example.org/frame.png', 'image/png' );
        $result = $this->provider()->imagine( 'Lake', ['start' => $frame], ['duration' => 5] );
        $this->assertSame( self::ID, $result->jobId() );
        $body = json_decode( (string) $this->requests()[0]->getBody(), true );
        $this->assertSame( $frame->url(), $body['first_frame'] );
        $this->assertSame( 0.8, $body['max_cost'] );
    }


    public function testResumeFailure() : void
    {
        $this->prisma( 'video', 'pixelrouter', ['api_key' => 'pr_live_fixture'] )
            ->response( ['status' => 'failed', 'id' => self::ID, 'sandbox' => false] );
        $this->expectException( FailedException::class );
        $this->provider()->resume( self::ID )->ready();
    }
}
