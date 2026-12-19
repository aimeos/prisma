<?php

namespace Aimeos\Prisma\Providers\Audio;

use Aimeos\Prisma\Contracts\Audio\Revoice;
use Aimeos\Prisma\Contracts\Audio\Speak;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;


class Murf extends Base implements Revoice, Speak
{
    private string $streamUrl;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'api-key', $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.murf.ai' ) );
        $this->streamUrl = $this->config( $config, 'stream_url', 'https://global.api.murf.ai/v1/speech/stream' );
    }


    public function revoice( Audio $audio, string $voice, array $options = [] ) : FileResponse
    {
        $allowed = $this->allowed( $options, ['channel_type', 'format', 'pitch', 'rate', 'sample_rate'] ) + ['format' => 'mp3'];

        $request = $this->payload( ['voice_id' => $voice] + $allowed, ['file' => $audio] );
        $response = $this->client()->post( '/v1/voice-changer/convert', ['multipart' => $request] );

        $this->validate( $response );

        if( !is_string( $url = $this->fromJson( $response )['audio_file'] ?? null ) || $url === '' ) {
            throw new FailedException( 'No audio in Murf response' );
        }

        return $this->fileResponse()->addUrl( $url, mimeType: $this->formatMime( $allowed['format'] ) );
    }


    public function speak( string $text, ?string $voice = null, array $options = [] ) : FileResponse
    {
        $selected = $voice ?: 'en-US-natalie';
        $model = $this->modelName( 'FALCON-2.1' );

        $allowed = $this->allowed( $options, [
            'channelType', 'format', 'locale', 'pitch', 'rate', 'sampleRate', 'style'
        ] );

        $request = ['voiceId' => $selected, 'text' => $text, 'model' => $model] + $allowed + ['format' => 'MP3'];
        $response = $this->client()->post( $this->streamUrl, ['json' => $request] );

        $this->validate( $response );

        $mimetype = $response->getHeaderLine( 'Content-Type' ) ?: 'audio/mpeg';
        return FileResponse::fromBinary( $response->getBody()->getContents(), $mimetype );
    }
}
