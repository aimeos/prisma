<?php

namespace Tests\Integration;

use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Prisma;
use PHPUnit\Framework\TestCase;


/**
 * Live MartLLM integration tests.
 *
 * Each request is sent with max_cost, so no test is billed above it. Set MARTLLM_API_KEY
 * in .env (optionally MARTLLM_API_URL) and run:
 *
 *   vendor/bin/phpunit -c phpunit-integration.xml tests/Integration/MartllmTest.php
 */
class MartllmTest extends TestCase
{
    public function testCancel() : void
    {
        $config = $this->config();

        $pending = Prisma::video()
            ->using( 'martllm', $config )
            ->ensure( 'imagine' )
            ->imagine( 'A paper boat crossing a rain-filled city street', [], [
                'duration' => 4,
                'resolution' => '480p',
                'max_cost' => 0.25,
            ] );

        $jobId = (string) $pending->jobId();
        $this->assertNotSame( '', $jobId );

        Prisma::video()->using( 'martllm', $config )->ensure( 'cancel' )->cancel( $jobId );

        // canceling is best effort: a job that can't be stopped anymore ends with a video
        try {
            $video = Prisma::video()->using( 'martllm', $config )->resume( $jobId );
            $this->assertGreaterThan( 0, strlen( (string) $video->binary() ) );
        } catch( FailedException $e ) {
            $this->assertNotSame( '', $e->getMessage() );
        }
    }


    public function testImagine() : void
    {
        $response = Prisma::image()
            ->using( 'martllm', $this->config() )
            ->ensure( 'imagine' )
            ->imagine( 'A watercolor lighthouse at dusk', [], [
                'size' => '1024x1024',
                'max_cost' => 0.1,
            ] );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );
        $this->assertStringStartsWith( 'image/', (string) $response->mimeType() );
        $this->assertGreaterThan( 0, $response->usage()->used() );

        file_put_contents( __DIR__ . '/results/martllm_imagine.png', $response->binary() );
    }


    public function testImagineReferences() : void
    {
        $response = Prisma::image()
            ->using( 'martllm', $this->config() )
            ->ensure( 'imagine' )
            ->imagine( 'The same photo as a watercolor painting', [
                Image::fromLocalPath( __DIR__ . '/assets/photo.jpg', 'image/jpeg' ),
            ], ['max_cost' => 0.1] );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );
        $this->assertStringStartsWith( 'image/', (string) $response->mimeType() );

        file_put_contents( __DIR__ . '/results/martllm_imagine_references.png', $response->binary() );
    }


    public function testImagineVideo() : void
    {
        $response = Prisma::video()
            ->using( 'martllm', $this->config() )
            ->ensure( 'imagine' )
            ->imagine( 'A paper boat crossing a rain-filled city street', [
                'start' => Image::fromLocalPath( __DIR__ . '/assets/photo.jpg', 'image/jpeg' ),
            ], [
                'duration' => 4,
                'aspectRatio' => '16:9',
                'resolution' => '480p',
                'max_cost' => 0.25,
            ] );

        $video = $response->first();
        $this->assertInstanceOf( Video::class, $video );
        $this->assertGreaterThan( 0, strlen( $video->binary() ) );
        $this->assertStringStartsWith( 'video/', (string) $video->mimeType() );
        $this->assertGreaterThan( 0, $response->usage()->used() );

        file_put_contents( __DIR__ . '/results/martllm_imagine.mp4', $video->binary() );
    }


    public function testResume() : void
    {
        $config = $this->config();

        $pending = Prisma::video()
            ->using( 'martllm', $config )
            ->ensure( 'imagine' )
            ->imagine( 'A red balloon rising over a field', [], [
                'duration' => 4,
                'resolution' => '480p',
                'max_cost' => 0.25,
            ] );

        $jobId = (string) $pending->jobId();
        $this->assertNotSame( '', $jobId );

        $response = Prisma::video()
            ->using( 'martllm', $config )
            ->ensure( 'resume' )
            ->resume( $jobId );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );
    }


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->safeLoad();

        if( empty( $_ENV['MARTLLM_API_KEY'] ) ) {
            $this->markTestSkipped( 'MARTLLM_API_KEY is not defined in the environment' );
        }

        if( !is_dir( __DIR__ . '/results' ) ) {
            mkdir( __DIR__ . '/results', 0777, true );
        }
    }


    /**
     * @return array<string, string>
     */
    private function config() : array
    {
        $config = ['api_key' => $_ENV['MARTLLM_API_KEY']];

        if( !empty( $_ENV['MARTLLM_API_URL'] ) ) {
            $config['url'] = $_ENV['MARTLLM_API_URL'];
        }

        return $config;
    }
}
