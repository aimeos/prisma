<?php

namespace Tests\Providers\Audio;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class OpenaiTest extends TestCase
{
    use MakesPrismaRequests;


    public function testDescribe() : void
    {
        $prisma = $this->prisma( 'audio', 'openai', ['api_key' => 'test'] );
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
            if( (string) $request->getUri() !== 'https://api.openai.com/v1/chat/completions' ) {
                return false;
            }

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'gpt-6-luna', $body['model'] );
        } );

        $this->assertEquals( 'an audio description', $response->text() );
    }


    public function testSpeak() : void
    {
        $response = $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( [
                'id' => 'chatcmpl-1',
                'choices' => [['message' => ['audio' => ['data' => base64_encode( 'WAV' ), 'transcript' => 'This is a test.']]]],
                'usage' => ['total_tokens' => 42],
            ] ) )
            ->ensure( 'speak' )
            ->speak( 'This is a test.', 'marin', ['response_format' => 'wav', 'instructions' => 'Cheerful'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.openai.com/v1/chat/completions', (string) $request->getUri() );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'gpt-audio-1.5', $body['model'] );
            $this->assertEquals( ['text', 'audio'], $body['modalities'] );
            $this->assertEquals( ['voice' => 'marin', 'format' => 'wav'], $body['audio'] );
            $this->assertStringEndsWith( 'Speech style: Cheerful', $body['messages'][0]['content'] );
            $this->assertStringEndsWith( "\n\nThis is a test.", $body['messages'][1]['content'] );
        } );

        $this->assertEquals( 'WAV', $response->binary() );
        $this->assertEquals( 'audio/wav', $response->mimeType() );
        $this->assertEquals( 42, $response->usage()->used() );
        $this->assertEquals( 'chatcmpl-1', $response->meta()['id'] );
    }


    public function testSpeakDefaults() : void
    {
        $response = $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( ['choices' => [['message' => ['audio' => ['data' => base64_encode( 'MP3' )]]]]] ) )
            ->speak( 'This is a test.', null, ['response_format' => 'aac'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( ['voice' => 'alloy', 'format' => 'mp3'], $body['audio'] );
        } );

        $this->assertEquals( 'MP3', $response->binary() );
        $this->assertEquals( 'audio/mpeg', $response->mimeType() );
    }


    public function testSpeakNoAudio() : void
    {
        $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
            ->response( json_encode( ['choices' => [['message' => ['content' => 'Sorry']]]] ) );

        $this->expectException( PrismaException::class );
        $this->provider()->speak( 'This is a test.' );
    }


    public function testTranscribe() : void
    {
        $response = $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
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
            $this->assertEquals( 'https://api.openai.com/v1/audio/transcriptions', (string) $request->getUri() );

            $body = $request->getBody()->getContents();
            $this->assertMatchesRegularExpression( '/name="model"\r\n.*\r\n\r\ngpt-transcribe\r\n/', $body );
            $this->assertMatchesRegularExpression( '/name="response_format"\r\n.*\r\n\r\njson\r\n/', $body );
        } );

        $this->assertEquals( 'Hello.', $response->text() );
    }


    #[DataProvider( 'browserContainerProvider' )]
    public function testTranscribeBrowserContainerFilename( string $mimeType, string $filename ) : void
    {
        $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
            ->response( '{"text":"Hello."}' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'audio data', $mimeType ) );

        $this->assertPrismaRequest( function( $request, $options ) use ( $mimeType, $filename ) {
            $body = $request->getBody()->getContents();

            $this->assertStringContainsString( 'filename="' . $filename . '"', $body );
            $this->assertStringContainsString( 'Content-Type: ' . $mimeType, $body );
        } );
    }


    public function testTranscribeLists() : void
    {
        $this->prisma( 'audio', 'openai', ['api_key' => 'test'] )
            ->response( '{"text":"Hello."}' )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), null, [
                'include' => ['logprobs'],
                'known_speaker_names' => ['agent', 'customer'],
                'timestamp_granularities' => ['word', 'segment'],
            ] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = $request->getBody()->getContents();

            $this->assertMatchesRegularExpression( '/name="include\[\]"\r\n.*\r\n\r\nlogprobs\r\n/', $body );
            $this->assertMatchesRegularExpression( '/name="timestamp_granularities\[\]"\r\n.*\r\n\r\nword\r\n/', $body );
            $this->assertMatchesRegularExpression( '/name="timestamp_granularities\[\]"\r\n.*\r\n\r\nsegment\r\n/', $body );
            $this->assertMatchesRegularExpression( '/name="known_speaker_names\[\]"\r\n.*\r\n\r\nagent\r\n/', $body );
            $this->assertMatchesRegularExpression( '/name="known_speaker_names\[\]"\r\n.*\r\n\r\ncustomer\r\n/', $body );
            $this->assertStringNotContainsString( 'name="timestamp_granularities"', $body );
        } );
    }


    /**
     * @return array<string, array{string, string}>
     */
    public static function browserContainerProvider() : array
    {
        return [
            'mp4' => ['video/mp4', 'audio.mp4'],
            'ogg' => ['video/ogg', 'audio.ogg'],
            'webm' => ['video/webm', 'audio.webm'],
        ];
    }
}
