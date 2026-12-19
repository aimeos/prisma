<?php

namespace Tests\Providers\Audio;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Files\Audio;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class AudiopodTest extends TestCase
{
    use MakesPrismaRequests;


    public function testDenoise() : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( '{
            "id": "12345",
            "status": "PENDING"
        }' );
        $prisma->response( '{
            "id": "12345",
            "status": "PENDING"
        }' );

        $file = $prisma->response( '{
                "id": "12345",
                "status": "COMPLETED",
                "output_url": "https://localhost/test.mp3"
            }' )->ensure( 'denoise' )
            ->denoise( Audio::fromBinary( 'MP3', 'audio/wav' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.audiopod.ai/api/v1/denoiser/denoise', (string) $request->getUri() );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( "https://localhost/test.mp3", $file->url() );
    }


    #[TestWith( ['denoise', ['id' => '.']] )]
    #[TestWith( ['transcribe', ['job_id' => '..']] )]
    public function testInvalidJobId( string $method, array $body ) : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( $body );

        // a job ID that resume() rejects mustn't be polled either
        try {
            $prisma->provider()->$method( Audio::fromBinary( 'MP3', 'audio/wav' ) );
            $this->fail( 'BadRequestException expected' );
        } catch( BadRequestException $e ) {
            $this->assertCount( 1, $this->requests() );
        }
    }


    public function testRevoice() : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( '{
            "id": "12345",
            "status": "PENDING"
        }' );
        $prisma->response( '{
            "id": "12345",
            "status": "PENDING"
        }' );

        $file = $prisma->response( '{
                "id": "12345",
                "status": "COMPLETED",
                "output_path": "test.mp3"
            }' )->ensure( 'revoice' )
            ->revoice( Audio::fromBinary( 'MP3', 'audio/wav' ), 'test' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.audiopod.ai/api/v1/voice/voice-convert', (string) $request->getUri() );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( "https://media.audiopod.ai/test.mp3", $file->url() );
    }


    public function testSpeak() : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( '{
            "job_id": "12345",
            "status": "PENDING"
        }' );
        $prisma->response( '{
            "job_id": "12345",
            "status": "PENDING"
        }' );

        $file = $prisma->response( '{
                "job_id": "12345",
                "status": "COMPLETED",
                "output_url": "https://localhost/test.mp3"
            }' )
            ->ensure( 'speak' )
            ->speak( 'This is a test.', 'test' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.audiopod.ai/api/v1/voice/voices/test/generate', (string) $request->getUri() );
        } );

        $this->assertFalse( $file->ready() );
        $this->assertEquals( "https://localhost/test.mp3", $file->url() );
        $this->assertEquals( 'audio/mpeg', $file->mimeType() );
    }


    public function testTranscribe() : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( '{
                "job_id": "12345",
                "status": "PENDING"
            }' );
        $prisma->response( '{
                "job_id": "12345",
                "status": "PENDING"
            }' );
        $prisma->response( '{
                "job_id": "12345",
                "status": "COMPLETED",
                "text": "Hello"
            }' );

        $response = $prisma->response(
            json_encode( [
                'segments' => [[
                    'id' => 0,
                    'start' => 0.05,
                    'end' => 0.65,
                    'text' => 'Hello',
                    'language' => 'en',
                    'confidence' => 0.3515625,
                    'speaker_id' => 0,
                    'speaker_label' => 'SPEAKER_00'
                ]],
                'statistics' => [
                    'speaker_count' => 1
                ]
            ] ) )
            ->ensure( 'transcribe' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ), 'en' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.audiopod.ai/api/v1/transcription/transcribe-upload', (string) $request->getUri() );
            // no model selects the default accuracy tier of Audiopod
            $this->assertStringNotContainsString( 'name="model_type"', (string) $request->getBody() );
        } );

        $this->assertFalse( $response->ready() );
        $this->assertEquals( 'Hello', $response->text() );

        $this->assertPrismaRequest( function( $request, $options ) {
            return (string) $request->getUri() === 'https://api.audiopod.ai/api/v1/transcription/jobs/12345/transcript';
        }, 'Transcript not fetched from the jobs endpoint' );
    }


    public function testTranscribeModel() : void
    {
        $prisma = $this->prisma( 'audio', 'audiopod', ['api_key' => 'test'] );
        $prisma->response( '{"job_id": "12345", "status": "PENDING"}' );
        $prisma->response( '{"job_id": "12345", "status": "COMPLETED"}' );

        $response = $prisma->response( '{"segments": [{"text": "Hello"}]}' )
            ->ensure( 'transcribe' )
            ->model( 'premium' )
            ->transcribe( Audio::fromBinary( 'MP3', 'audio/mpeg' ) );

        $this->assertEquals( 'Hello', $response->text() );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = (string) $request->getBody();
            $this->assertMatchesRegularExpression( '/name="model_type"\r\n(.*\r\n)*\r\npremium\r\n/', $body );
        } );
    }
}
