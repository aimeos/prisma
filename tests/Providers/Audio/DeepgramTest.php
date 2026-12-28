<?php

namespace Tests\Providers\Audio;

use Aimeos\Prisma\Files\Audio;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class DeepgramTest extends TestCase
{
    use MakesPrismaRequests;


    public function testSpeak() : void
    {
        $response = $this->prisma( 'audio', 'deepgram', ['api_key' => 'test'] )
            ->response( 'MP3' )
            ->ensure( 'speak' )
            ->speak( 'This is a test.', 'test' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.deepgram.com/v1/speak?model=test', (string) $request->getUri() );
        } );

        $this->assertEquals( 'MP3', $response->binary() );
    }


    public function testTranscribe() : void
    {
        $response = $this->prisma( 'audio', 'deepgram', ['api_key' => 'test'] )
            ->response( '{
                "results": {
                    "channels": [{
                        "alternatives": [{
                            "transcript": "Hello",
                            "confidence": 1.1,
                            "paragraphs": {
                                "transcript": "Hello",
                                "paragraphs": [{
                                    "sentences": [{
                                        "text": "Hello",
                                        "start": 1.1,
                                        "end": 1.1
                                    }],
                                    "speaker": 1.1,
                                    "num_words": 1.1,
                                    "start": 1.1,
                                    "end": 1.1
                                }]
                            }
                        }]
                    }]
                }
            }' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.deepgram.com/v1/listen?model=nova-3&language=en', (string) $request->getUri() );
        } );

        $this->assertEquals( 'Hello', $response->text() );
    }


    public function testTranscribeUrl() : void
    {
        $response = $this->prisma( 'audio', 'deepgram', ['api_key' => 'test'] )
            ->response( ['results' => ['channels' => [['alternatives' => [['transcript' => 'Hello']]]]]] )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromUrl( 'https://example.com/speech.mp3' ) );

        // the audio is fetched by Deepgram, so it isn't downloaded first
        $this->assertCount( 1, $this->requests() );
        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.deepgram.com/v1/listen?model=nova-3', (string) $request->getUri() );
            $this->assertEquals( 'application/json', $request->getHeaderLine( 'Content-Type' ) );
            $this->assertEquals( '{"url":"https:\/\/example.com\/speech.mp3"}', (string) $request->getBody() );
        } );

        $this->assertEquals( 'Hello', $response->text() );
    }


    public function testTranscribeUrlUploaded() : void
    {
        $this->prisma( 'audio', 'deepgram', ['api_key' => 'test'] )->response( [] );
        $this->response( [] );
        $this->response( [] );

        $files = new HandlerStack( new MockHandler( array_fill( 0, 3, new Response( 200, [], 'MP3' ) ) ) );
        $http = PublicAudio::fromUrl( 'http://93.184.215.14/speech.mp3', 'audio/mpeg' )->withClientHandler( $files );
        $loaded = PublicAudio::fromUrl( 'https://93.184.215.14/speech.mp3', 'audio/mpeg' )->withClientHandler( $files );
        $loaded->binary();
        $internal = Audio::fromUrl( 'https://minio.example.com/speech.mp3', 'audio/mpeg' )->withInternalHosts()->withClientHandler( $files );

        foreach( [$http, $loaded, $internal] as $audio ) {
            $this->provider()->transcribe( $audio );
        }

        $this->assertCount( 3, $this->requests() );

        foreach( $this->requests() as $request )
        {
            $this->assertSame( 'audio/mpeg', $request->getHeaderLine( 'Content-Type' ) );
            $this->assertSame( 'MP3', (string) $request->getBody() );
        }
    }
}


/**
 * Audio which is public in spite of its handler, so only the scheme and the loaded content matter
 */
class PublicAudio extends Audio
{
    public function publicUrl() : ?string
    {
        return $this->url();
    }
}
