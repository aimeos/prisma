<?php

namespace Aimeos\Prisma\Providers\Audio;

use Aimeos\Prisma\Contracts\Audio\Revoice;
use Aimeos\Prisma\Contracts\Audio\Speak;
use Aimeos\Prisma\Contracts\Audio\Transcribe;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;


class Elevenlabs extends Base implements Revoice, Speak, Transcribe
{
    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'xi-api-key', $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.elevenlabs.io' ) );
    }


    public function revoice( Audio $audio, string $voice, array $options = [] ) : FileResponse
    {
        $model = $this->modelName( 'eleven_multilingual_sts_v2' );

        $allowed = $this->allowed( $options, [
            'voice_settings', 'seed', 'remove_background_noise', 'file_format'
        ] );

        $request = $this->payload( ['model_id' => $model] + $allowed, ['audio' => $audio] );
        $response = $this->client()->post( '/v1/speech-to-speech/' . $this->voiceId( $voice ), ['multipart' => $request] );

        $this->validate( $response );

        $mimetype = $response->getHeaderLine( 'Content-Type' ) ?: 'audio/mpeg';
        return FileResponse::fromBinary( $response->getBody()->getContents(), $mimetype );
    }


    public function speak( string $text, ?string $voice = null, array $options = [] ) : FileResponse
    {
        $selected = $voice ?: 'JBFqnCBsd6RMkjVDRZzb';
        $model = $this->modelName( 'eleven_v4' );

        $allowed = $this->allowed( $options, [
            'language_code', 'voice_settings', 'pronunciation_dictionary_locators', 'seed',
            'previous_text', 'next_text', 'previous_request_ids', 'next_request_ids',
            'apply_text_normalization', 'apply_language_text_normalization'
        ] );

        $request = ['model_id' => $model, 'text' => $text] + $allowed;
        $response = $this->client()->post( '/v1/text-to-speech/' . $this->voiceId( $selected ), ['json' => $request] );

        $this->validate( $response );

        $mimetype = $response->getHeaderLine( 'Content-Type' ) ?: 'audio/mpeg';
        return FileResponse::fromBinary( $response->getBody()->getContents(), $mimetype );
    }


    public function transcribe( Audio $audio, ?string $lang = null, array $options = [] ) : TextResponse
    {
        $allowed = $this->allowed( $options, [
            'tag_audio_events', 'num_speakers', 'diarize', 'diarization_threshold',
            'file_format', 'temperature', 'seed', 'use_multi_channel', 'timestamps_granularity'
        ] );

        $request = [
            'cloud_storage_url' => $audio->url(),
            'language_code' => $lang ?: null,
            'model_id' => $this->modelName( 'scribe_v2' ),
        ] + $allowed;

        $request = $this->payload( $request, ['file' => $audio->url() ? null : $audio] );
        $response = $this->client()->post( 'v1/speech-to-text', ['multipart' => $request] );

        $this->validate( $response );

        /** @var array<string, mixed> */
        $data = $this->fromJson( $response );

        /** @var array<string, mixed> */
        $usage = $data['usage'] ?? [];
        $totalTokens = $usage['total_tokens'] ?? 0;

        /** @var array<int, array<string, mixed>> */
        $words = $data['words'] ?? [];

        $text = $data['text'] ?? '';

        return TextResponse::fromText( is_string( $text ) ? $text : '' )
            ->withUsage( is_numeric( $totalTokens ) ? (float) $totalTokens : 0, $usage )
            ->withStructured( $words );
    }


    /**
     * Returns the voice ID as a single path segment, so it can't change the endpoint.
     *
     * @param string $voice Voice ID passed by the application
     * @return string URL encoded voice ID
     * @throws BadRequestException If the voice ID is empty or consists of dots only
     */
    protected function voiceId( string $voice ) : string
    {
        if( trim( $voice, '.' ) === '' ) {
            throw new BadRequestException( 'Invalid voice ID' );
        }

        return rawurlencode( $voice );
    }
}
