<?php

namespace Tests\Integration;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Prisma;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;


class BriaTest extends TestCase
{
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
}
