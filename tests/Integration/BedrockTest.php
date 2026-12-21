<?php

namespace Tests\Integration;

use Aimeos\Prisma\Prisma;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Schema\Schema;
use PHPUnit\Framework\TestCase;


class BedrockTest extends TestCase
{
    public function testDescribeVideo() : void
    {
        $video = Video::fromLocalPath( __DIR__ . '/assets/flower.mp4', 'video/mp4' );
        $response = Prisma::video()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->ensure( 'describe' )
            ->describe( $video );

        $this->assertStringContainsStringIgnoringCase( 'flower', $response->text() );
    }


    public function testImagine() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']])
            ->ensure( 'imagine' )
            ->imagine( 'a cartoon dog', [$image] );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/bedrock_imagine.png', $response->binary() );
    }


    public function testImagineVideo() : void
    {
        if( empty( $_ENV['BEDROCK_S3_URI'] ) ) {
            $this->markTestSkipped( 'BEDROCK_S3_URI is not defined in the environment' );
        }

        $config = ['api_key' => $_ENV['BEDROCK_API_KEY'], 's3_uri' => $_ENV['BEDROCK_S3_URI']];
        $pending = Prisma::video()->using( 'bedrock', $config )
            ->ensure( 'imagine' )
            ->imagine( 'A paper boat crossing a rain-filled city street' );

        // queued job: continue polling with a new provider instance
        $response = Prisma::video()->using( 'bedrock', $config )->ensure( 'resume' )->resume( (string) $pending->jobId() );
        $video = $response->first();

        $this->assertInstanceOf( Video::class, $video );
        $this->assertNotEmpty( $video->url() );
    }


    public function testInpaint() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $mask = Image::fromLocalPath( __DIR__ . '/assets/mask.png' );

        $response = Prisma::image()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']])
            ->ensure( 'inpaint' )
            ->inpaint( $image, $mask, 'add eye glasses' );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/bedrock_inpaint.png', $response->binary() );
    }


    public function testIsolate() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::image()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']])
            ->ensure( 'isolate' )
            ->isolate( $image );

        $this->assertGreaterThan( 0, strlen( $response->binary() ) );

        file_put_contents( __DIR__ . '/results/bedrock_isolate.png', $response->binary() );
    }


    public function testStream() : void
    {
        $deltas = [];

        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->ensure( 'stream' )
            ->stream( 'What is the capital of France? Reply with only the city name.' );

        foreach( $response->stream() as $chunk ) {
            if( is_string( $chunk ) ) {
                $deltas[] = $chunk;
            }
        }

        $this->assertNotEmpty( $deltas );
        $this->assertStringContainsStringIgnoringCase( 'Paris', $response->text() );
    }


    public function testStreamTools() : void
    {
        [$next, $ahead] = \Tests\Fixtures\PassphraseTools::make();

        $steps = [];
        $text = '';

        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->withTools( [$next, $ahead] )
            ->withToolChoice( \Aimeos\Prisma\Providers\Base::REQUIRED )
            ->withMaxSteps( 5 )
            ->ensure( 'stream' )
            ->stream( 'Give me the next passphrase and the passphrase for 2 days from now.' );

        foreach( $response->stream() as $chunk ) {
            if( $chunk instanceof \Aimeos\Prisma\Tools\Step ) {
                $steps[] = $chunk->name() . ':' . ( $chunk->done() ? 'done' : 'start' );
            } else {
                $text .= $chunk;
            }
        }

        // each executed tool is announced (start) and completed (done) over the stream
        $this->assertContains( 'get_next_passphrase:start', $steps );
        $this->assertContains( 'get_next_passphrase:done', $steps );

        // the final answer is streamed after the tool loop folds the results back in
        $this->assertNotEmpty( $text );
        $this->assertGreaterThanOrEqual( 2, count( $response->steps() ) );
        $this->assertStringContainsStringIgnoringCase( 'wobbly-marmalade-1987', $response->text() );
        $this->assertStringContainsStringIgnoringCase( 'crimson-otter-4521', $response->text() );
    }


    public function testStructured() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string()->required(),
            'age' => Schema::integer()->required(),
        ] );
        $schema->type()->withoutAdditionalProperties();

        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->ensure( 'structure' )
            ->structure( 'Extract the person: John is 30 years old.', $schema );

        $this->assertEquals( 'John', $response->structured()['name'] );
        $this->assertEquals( 30, $response->structured()['age'] );
    }


    public function testTools() : void
    {
        [$next, $ahead] = \Tests\Fixtures\PassphraseTools::make();

        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->withTools( [$next, $ahead, \Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->withToolChoice( \Aimeos\Prisma\Providers\Base::REQUIRED )
            ->withMaxSteps( 5 )
            ->ensure( 'write' )
            ->write( 'Give me the next passphrase and the passphrase for 2 days from now.' );

        $this->assertGreaterThanOrEqual( 2, count( $response->steps() ) );
        $this->assertStringContainsStringIgnoringCase( 'wobbly-marmalade-1987', $response->text() );
        $this->assertStringContainsStringIgnoringCase( 'crimson-otter-4521', $response->text() );
    }


    public function testVectorize() : void
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVQI12NgYGAAAAAEAAEnNCcKAAAAAElFTkSuQmCC';
        $image = Image::fromBase64( $base64, 'image/png' );
        $response = Prisma::image()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']])
            ->ensure( 'vectorize' )
            ->vectorize( [$image] );

        $this->assertCount( 1, $response->vectors() );
        $this->assertCount( 1024, $response->vectors()[0] );
    }


    public function testWrite() : void
    {
        $image = Image::fromLocalPath( __DIR__ . '/assets/cat.png' );
        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->ensure( 'write' )
            ->write( 'What animal is in this image? Reply with just the animal name.', [$image] );

        $this->assertStringContainsStringIgnoringCase( 'cat', $response->text() );
    }


    public function testVectorizeText() : void
    {
        $response = Prisma::text()
            ->using( 'bedrock', ['api_key' => $_ENV['BEDROCK_API_KEY']] )
            ->ensure( 'vectorize' )
            ->vectorize( ['The quick brown fox', 'jumps over the lazy dog'], 512 );

        $this->assertCount( 2, $response->vectors() );
        $this->assertCount( 512, $response->first() );
    }


    protected function setUp() : void
    {
        \Dotenv\Dotenv::createImmutable( dirname( __DIR__, 2 ) )->load();

        if( empty( $_ENV['BEDROCK_API_KEY'] ) ) {
            $this->markTestSkipped( 'BEDROCK_API_KEY is not defined in the environment' );
        }
    }
}
