<?php

namespace Tests\Integration;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;
use PHPUnit\Framework\TestCase;


class ImagineartTest extends TestCase
{
    public function testImagineImage() : void
    {
        $response = Prisma::image()
            ->using( 'imagineart', ['api_key' => $_ENV['IMAGINEART_API_KEY']] )
            ->ensure( 'imagine' )
            ->imagine( 'A grumpy cat wearing a tiny hat' );

        $image = $response->first();

        $this->assertInstanceOf( Image::class, $image );
        $this->assertNotEmpty( $image->url() ?? $image->binary() );
    }


    public function testImagineVideo() : void
    {
        $response = Prisma::video()
            ->using( 'imagineart', ['api_key' => $_ENV['IMAGINEART_API_KEY']] )
            ->ensure( 'imagine' )
            ->imagine( 'A paper boat crossing a rain-filled city street' );

        $video = $response->first();

        $this->assertInstanceOf( Video::class, $video );
        $this->assertNotEmpty( $video->url() ?? $video->binary() );
    }


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->load();

        if( empty( $_ENV['IMAGINEART_API_KEY'] ) ) {
            $this->markTestSkipped( 'IMAGINEART_API_KEY is not defined in the environment' );
        }
    }
}
