<?php

namespace Tests\Integration;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;


class BriaTest extends TestCase
{
    private const ASSETS = 'https://raw.githubusercontent.com/aimeos/prisma/master/tests/Integration/assets/';


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->safeLoad();

        if( empty( $_ENV['BRIA_API_KEY'] ) ) {
            $this->markTestSkipped( 'BRIA_API_KEY is not defined in the environment' );
        }
    }


    #[DataProvider('operations')]
    public function testImageOperation( string $method, array $arguments ) : void
    {
        $response = Prisma::image()->using( 'bria', ['api_key' => $_ENV['BRIA_API_KEY']] )
            ->ensure( $method )->$method( ...$arguments );

        $this->assertNotEmpty( $response->binary() );
        $this->assertStringStartsWith( 'image/', $response->mimeType() );
        $this->assertNotFalse( getimagesizefromstring( $response->binary() ) );
    }


    public static function operations() : array
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $background = Image::fromLocalPath( __DIR__ . '/assets/photo.jpg' );
        $mask = Image::fromLocalPath( __DIR__ . '/assets/mask.png' );
        $eraseMask = Image::fromLocalPath( __DIR__ . '/assets/mask-erase.png' );

        return [
            'background' => ['background', [$image, 'A forest']],
            'erase' => ['erase', [$image, $eraseMask]],
            'imagine' => ['imagine', ['A cartoon fox in a forest']],
            'inpaint' => ['inpaint', [$image, $mask, 'add eye glasses']],
            'isolate' => ['isolate', [$image]],
            'relocate' => ['relocate', [$image, $background]],
            'repaint' => ['repaint', [$image, 'A watercolor painting']],
            'uncrop' => ['uncrop', [$image, 100, 100, 100, 100]],
            'upscale' => ['upscale', [$image, 2]],
        ];
    }


    #[DataProvider('videoOperations')]
    public function testVideoOperation( string $method, array $arguments ) : void
    {
        $response = Prisma::video()->using( 'bria', ['api_key' => $_ENV['BRIA_API_KEY']] )
            ->ensure( $method )->$method( ...$arguments );

        $this->assertNotEmpty( $response->binary() );
    }


    public static function videoOperations() : array
    {
        $video = Video::fromUrl( self::ASSETS . 'flower.mp4', 'video/mp4' );

        return [
            'isolate' => ['isolate', [$video]],
            'relocate' => ['relocate', [$video, Image::fromUrl( self::ASSETS . 'photo.jpg', 'image/jpeg' )]],
            'upscale' => ['upscale', [$video, 2]],
        ];
    }
}
