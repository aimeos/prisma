<?php

namespace Tests\Providers\Audio;

use Aimeos\Prisma\Files\Audio;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class GroqTest extends TestCase
{
    use MakesPrismaRequests;


    public function testDescribeSummaryFails() : void
    {
        $this->prisma( 'audio', 'groq', ['api_key' => 'test'] )->response( ['text' => 'transcript'] );
        $this->response( ['error' => ['message' => 'slow down']], [], 429 );

        $this->expectException( \Aimeos\Prisma\Exceptions\RateLimitException::class );
        $this->expectExceptionMessage( 'slow down' );
        $this->provider()->describe( Audio::fromBinary( 'MP3', 'audio/mpeg' ) );
    }


    public function testDescribe() : void
    {
        $prisma = $this->prisma( 'audio', 'groq', ['api_key' => 'test'] );
        $prisma->response( json_encode( [
            'text' => 'an audio description'
        ] ) );
        $response = $prisma->response( json_encode( [
            'choices' => [[
                'message' => [
                    'content' => 'an audio description'
                ]
            ]]
        ] ) )
            ->ensure( 'describe' )
            ->describe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.groq.com/openai/v1/audio/transcriptions', (string) $request->getUri() );
        } );

        $this->assertEquals( 'an audio description', $response->text() );
    }


    public function testSpeak() : void
    {
        $response = $this->prisma( 'audio', 'groq', ['api_key' => 'test'] )
            ->response( 'MP3' )
            ->ensure( 'speak' )
            ->speak( 'This is a test.', 'test' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.groq.com/openai/v1/audio/speech', (string) $request->getUri() );
        } );

        $this->assertEquals( 'MP3', $response->binary() );
    }


    public function testTranscribe() : void
    {
        $response = $this->prisma( 'audio', 'groq', ['api_key' => 'test'] )
            ->response( '{
                "task":"transcribe",
                "language":"english",
                "duration":1.1699999570846558,
                "text":"Hello.",
                "segments":[{
                    "id":0,
                    "seek":0,
                    "start":0.0,
                    "end":1.0,
                    "text":" Hello.",
                    "tokens":[50364,2425,13,50414],
                    "temperature":0.0,
                    "avg_logprob":-0.8247560262680054,
                    "compression_ratio":0.4285714328289032,
                    "no_speech_prob":0.25014108419418335
                }],
                "usage":{
                    "type":"duration",
                    "seconds":2
                }
            }' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.groq.com/openai/v1/audio/transcriptions', (string) $request->getUri() );
        } );

        $this->assertEquals( 'Hello.', $response->text() );
    }


    public function testTranscribeUrl() : void
    {
        $this->prisma( 'audio', 'groq', ['api_key' => 'test'] )
            ->response( '{"text":"Hello."}' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromUrl( 'https://example.com/hello.mp3' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = $request->getBody()->getContents();

            $this->assertMatchesRegularExpression( '/name="url"\r\n.*\r\n\r\nhttps:\/\/example.com\/hello.mp3\r\n/', $body );
            $this->assertStringNotContainsString( 'name="file"', $body );
        } );
    }
}
