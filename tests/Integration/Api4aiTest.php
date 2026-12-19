<?php

namespace Tests\Integration;

use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;


class Api4aiTest extends TestCase
{
    public function testIsolate() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'api4ai', ['api_key' => $_ENV['API4AI_API_KEY']])
            ->ensure( 'isolate' )
            ->isolate( $image );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/api4ai_isolate.png', $response->binary() );
    }


    public function testRelocate() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/product.png' );
        $bgimage = Image::fromLocalPath( __DIR__ . '/assets/photo.jpg' );

        $response = Prisma::image()
            ->using( 'api4ai', ['api_key' => $_ENV['API4AI_API_KEY']])
            ->ensure( 'relocate' )
            ->relocate( $image, $bgimage );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/api4ai_relocate.png', $response->binary() );
    }


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->load();

        if( empty( $_ENV['API4AI_API_KEY'] ) ) {
            $this->markTestSkipped( 'API4AI_API_KEY is not defined in the environment' );
        }
    }
}
