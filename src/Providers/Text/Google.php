<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Contracts\Text\Translate;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\TextResponse;


class Google extends Base implements Translate
{
    public function __construct( array $config )
    {
        // not sent as URL parameter because error messages contain the URL
        $this->header( 'x-goog-api-key', $this->apiKey( $config ) );
        $this->header( 'Content-Type', 'application/json' );
        $this->baseUrl( $this->config( $config, 'url', 'https://translation.googleapis.com' ) );
    }


    public function translate( array $texts, string $to, ?string $from = null, ?string $context = null, array $options = [] ) : TextResponse
    {
        $payload = [
            'q' => array_values( $texts ),
            'target' => $to,
            'format' => 'text',
        ] + $this->allowed( $options, [
            'model',
        ] );

        if( $from ) {
            $payload['source'] = $from;
        }

        $response = $this->client()->post( '/language/translate/v2', ['json' => $payload] );

        $data = $this->json( $response );
        /** @var array<string, mixed> $dataObj */
        $dataObj = $data['data'] ?? [];
        /** @var array<int, array<string, mixed>> $translations */
        $translations = $dataObj['translations'] ?? [];
        $translated = array_map( fn( $item ) => $item['translatedText'] ?? '', $translations );

        /** @var array<int, string|null> $translated */
        return TextResponse::fromTexts( $translated );
    }
}
