<?php

namespace Tests\Providers;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


/**
 * Files providers can't fetch themselves must be sent by content
 */
class InternalFilesTest extends TestCase
{
    use MakesPrismaRequests;


    /**
     * @return array<string, array{string, string, class-string<File>, string, \Closure}>
     */
    public static function providers() : array
    {
        $transcribe = fn( $provider, $file ) => $provider->transcribe( $file );

        return [
            'Adobe image' => ['image', 'adobe', Image::class, 'image/png', fn( $provider, $file ) => $provider->imagine( 'test', [$file] )],
            'Anthropic text' => ['text', 'anthropic', Image::class, 'image/png', fn( $provider, $file ) => $provider->write( 'test', [$file] )],
            'AudioPod demix' => ['audio', 'audiopod', Audio::class, 'audio/mpeg', fn( $provider, $file ) => $provider->demix( $file, 2 )],
            'AudioPod denoise' => ['audio', 'audiopod', Audio::class, 'audio/mpeg', fn( $provider, $file ) => $provider->denoise( $file )],
            'AudioPod transcribe' => ['audio', 'audiopod', Audio::class, 'audio/mpeg', $transcribe],
            'Azure recognize' => ['image', 'azure', Image::class, 'image/png', fn( $provider, $file ) => $provider->recognize( $file )],
            'ElevenLabs transcribe' => ['audio', 'elevenlabs', Audio::class, 'audio/mpeg', $transcribe],
            'Groq transcribe' => ['audio', 'groq', Audio::class, 'audio/mpeg', $transcribe],
            'Luma image' => ['video', 'luma', Image::class, 'image/png', fn( $provider, $file ) => $provider->imagine( 'test', ['start' => $file] )],
            'Luma video' => ['video', 'luma', Video::class, 'video/mp4', fn( $provider, $file ) => $provider->repaint( $file, 'test' )],
            'Mistral transcribe' => ['audio', 'mistral', Audio::class, 'audio/mpeg', $transcribe],
        ];
    }


    /**
     * @param class-string<File> $class
     */
    #[DataProvider( 'providers' )]
    public function testContentSent( string $type, string $name, string $class, string $mime, \Closure $call ) : void
    {
        $provider = $this->prisma( $type, $name, ['api_key' => 'test', 'client_id' => 'test', 'client_secret' => 'test'] )->provider();

        foreach( range( 1, 5 ) as $i ) {
            $this->response( ['access_token' => 'token', 'expires_in' => 3600] );
        }

        $files = HandlerStack::create( new MockHandler( [new Response( 200, [], 'CONTENT' )] ) );
        $file = $class::fromUrl( 'https://minio.internal/file', $mime )->withInternalHosts()->withClientHandler( $files );

        try {
            $call( $provider, $file );
        } catch( PrismaException $e ) {
            // the responses don't contain results, only the requests matter
        }

        $bodies = implode( "\n", array_map( fn( $request ) => stripslashes( (string) $request->getBody() ), $this->requests() ) );

        $this->assertStringNotContainsString( 'minio.internal', $bodies );
        $this->assertMatchesRegularExpression( '/CONTENT|' . base64_encode( 'CONTENT' ) . '/', $bodies );
    }
}
