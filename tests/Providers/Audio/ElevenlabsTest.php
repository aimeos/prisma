<?php

namespace Tests\Providers\Audio;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Audio;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class ElevenlabsTest extends TestCase
{
    use MakesPrismaRequests;


    public function testRevoice() : void
    {
        $response = $this->prisma( 'audio', 'elevenlabs', ['api_key' => 'test'] )
            ->response( 'MP3' )
            ->ensure( 'revoice' )
            ->revoice( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'JBFqnCBsd6RMkjVDRZzb' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.elevenlabs.io/v1/speech-to-speech/JBFqnCBsd6RMkjVDRZzb', (string) $request->getUri() );
        } );

        $this->assertEquals( 'MP3', $response->binary() );
    }


    public function testSpeak() : void
    {
        $response = $this->prisma( 'audio', 'elevenlabs', ['api_key' => 'test'] )
            ->response( 'MP3' )
            ->ensure( 'speak' )
            ->speak( 'This is a test.', 'test' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.elevenlabs.io/v1/text-to-speech/test', (string) $request->getUri() );
        } );

        $this->assertEquals( 'MP3', $response->binary() );
    }


    public function testVoiceEncoded() : void
    {
        $this->prisma( 'audio', 'elevenlabs', ['api_key' => 'test'] )->response( 'MP3' );
        $this->response( 'MP3' );

        $this->provider()->speak( 'This is a test.', '../../v1/user?a=b' );
        $this->provider()->revoice( Audio::fromBinary( 'MP3', 'audio/mpeg' ), '../../v1/user?a=b' );

        $this->assertSame( [
            'https://api.elevenlabs.io/v1/text-to-speech/..%2F..%2Fv1%2Fuser%3Fa%3Db',
            'https://api.elevenlabs.io/v1/speech-to-speech/..%2F..%2Fv1%2Fuser%3Fa%3Db',
        ], array_map( fn( $request ) => (string) $request->getUri(), $this->requests() ) );
    }


    #[TestWith( ['.'] )]
    #[TestWith( ['..'] )]
    public function testVoiceInvalid( string $voice ) : void
    {
        $this->expectException( BadRequestException::class );
        $this->prisma( 'audio', 'elevenlabs', ['api_key' => 'test'] )->response( 'MP3' )->speak( 'This is a test.', $voice );
    }


    public function testTranscribe() : void
    {
        $response = $this->prisma( 'audio', 'elevenlabs', ['api_key' => 'test'] )
            ->response( '{
                "language_code": "en",
                "language_probability": 0.98,
                "text": "Hello",
                "words": [{
                    "text": "Hello",
                    "start": 0,
                    "end": 0.5,
                    "type": "word",
                    "speaker_id": "speaker_1",
                    "logprob": -0.124
                }]
            }' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.elevenlabs.io/v1/speech-to-text', (string) $request->getUri() );
        } );

        $this->assertEquals( 'Hello', $response->text() );
    }
}
