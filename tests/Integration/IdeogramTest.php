<?php

namespace Tests\Integration;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Prisma;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;


class IdeogramTest extends TestCase
{
    public function testBackground() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'background' )
            ->background( $image, 'A sunny beach', ['rendering_speed' => 'TURBO'] );

        $this->assertGreaterThan( 0, strlen( (string) $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_background.png', $response->binary() );
    }


    public function testDescribe() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'describe' )
            ->describe( $image );

        $this->assertNotEmpty( $response->text() );
        $this->assertNotEmpty( $response->structured() );
    }


    public function testDetext() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/detext.jpg' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'detext' )
            ->detext( $image );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_detext.png', $response->binary() );
    }


    public function testErase() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/photo.jpg' );
        $mask = Image::fromLocalPath( __DIR__ . '/assets/mask-erase.png' );

        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'erase' )
            ->erase( $image, $mask );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_erase.png', $response->binary() );
    }


    #[TestWith( [false] )]
    #[TestWith( [true] )]
    public function testImagine( bool $async ) : void
    {
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'imagine' )
            ->imagine( 'A watercolor painting of a cat sitting beside a vase of flowers', [], ['async' => $async, 'quality' => 'low'] );

        if( $async ) {
            $this->assertNotEmpty( $response->meta()['generation_id'] );
        }

        $binary = (string) $response->binary();
        $this->assertGreaterThan( 0, strlen( $binary ) );
        $this->assertTrue( $response->ready() );

        if( $async ) {
            $this->assertSame( 'completed', $response->meta()['status'] );
        }

        file_put_contents( __DIR__ . '/results/ideogram_imagine' . ( $async ? '_async' : '' ) . '.png', $binary );
    }


    public function testImagineV3() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->imagine( 'A cat sitting beside a vase of flowers', [$image], [
                'rendering_speed' => 'TURBO',
                'size' => '16:9',
            ] );

        $this->assertGreaterThan( 0, strlen( (string) $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_imagine_v3.png', $response->binary() );
    }


    public function testInpaint() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $mask = Image::fromLocalPath( __DIR__ . '/assets/mask.png' );

        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'inpaint' )
            ->inpaint( $image, $mask, 'add eye glasses', ['rendering_speed' => 'TURBO'] );

        $this->assertGreaterThan( 0, strlen( (string) $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_inpaint.png', $response->binary() );
    }


    public function testIsolate() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'isolate' )
            ->isolate( $image );

        $this->assertTransparentPng( (string) $response->binary() );

        file_put_contents( __DIR__ . '/results/ideogram_isolate.png', $response->binary() );
    }


    public function testRepaint() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'repaint' )
            ->repaint( $image, 'Repaint the scene as a watercolor illustration', ['quality' => 'low'] );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/ideogram_repaint.png', $response->binary() );
    }


    public function testResume() : void
    {
        $config = ['api_key' => $_ENV['IDEOGRAM_API_KEY']];
        $pending = Prisma::image()->using( 'ideogram', $config )
            ->imagine( 'A watercolor painting of a cat sitting beside a vase of flowers', [], ['async' => true] );

        // queued job: resume the pending job with a new provider instance
        $jobId = $pending->jobId();
        $response = Prisma::image()->using( 'ideogram', $config )->ensure( 'resume' )->resume( (string) $jobId );

        $this->assertGreaterThan( 0, strlen( (string) $response->binary() ) );
        $this->assertSame( 'completed', $response->meta()['status'] );
    }


    public function testUpscale() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->ensure( 'upscale' )
            ->upscale( $image, 2 );

        $this->assertGreaterThan( 0, strlen( (string) $response->binary() ) );
        $this->assertSame( 640, $response->meta()['width'] );

        file_put_contents( __DIR__ . '/results/ideogram_upscale.png', $response->binary() );
    }


    #[TestWith( [false] )]
    #[TestWith( [true] )]
    public function testImagineTransparent( bool $async ) : void
    {
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->imagine( 'A watercolor sunflower on a transparent background', [], [
                'async' => $async,
                'transparent' => true,
                'aspect_ratio' => '1x1',
                'output_resolution' => '1K',
                'rendering_speed' => 'TURBO',
            ] );

        if( $async ) {
            $this->assertNotEmpty( $response->meta()['generation_id'] );
        }

        $binary = (string) $response->binary();
        $this->assertTransparentPng( $binary );
        $this->assertTrue( $response->ready() );

        if( $async ) {
            $this->assertSame( 'completed', $response->meta()['status'] );
        }

        file_put_contents( __DIR__ . '/results/ideogram_imagine_transparent' . ( $async ? '_async' : '' ) . '.png', $binary );
    }


    public function testRepaintTransparent() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'ideogram', ['api_key' => $_ENV['IDEOGRAM_API_KEY']] )
            ->repaint( $image, 'Turn the cat into a watercolor illustration on a transparent background', [
                'transparent' => true,
            ] );

        $binary = (string) $response->binary();
        $this->assertTransparentPng( $binary );

        file_put_contents( __DIR__ . '/results/ideogram_repaint_transparent.png', $binary );
    }


    private function assertTransparentPng( string $binary ) : void
    {
        $this->assertSame( 'image/png', ( new \finfo( FILEINFO_MIME_TYPE ) )->buffer( $binary ) );
        $image = imagecreatefromstring( $binary );
        $this->assertNotFalse( $image );
        $transparent = false;

        for( $y = 0; $y < imagesy( $image ); $y++ )
        {
            for( $x = 0; $x < imagesx( $image ); $x++ )
            {
                if( imagecolorsforindex( $image, imagecolorat( $image, $x, $y ) )['alpha'] > 0 ) {
                    $transparent = true;
                    break 2;
                }
            }
        }

        $this->assertTrue( $transparent, 'The image must contain transparent pixels' );
    }


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->load();

        if( empty( $_ENV['IDEOGRAM_API_KEY'] ) ) {
            $this->markTestSkipped( 'IDEOGRAM_API_KEY is not defined in the environment' );
        }
    }
}
