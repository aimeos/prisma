<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageResponse;
use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Recognize;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;


class Azure extends Base implements Imagine, Recognize, Repaint
{
    use HasImageResponse;
    use HasImageSize;

    /** Whether the endpoint of the Foundry resource is configured, which the MAI image models require */
    private bool $foundry;


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $region = $this->config( $config, 'region', 'eastus' );
        $url = $this->config( $config, 'url', 'https://' . $region . '.api.cognitive.microsoft.com' );
        $this->foundry = $this->config( $config, 'url' ) !== '';

        $this->header( 'Ocp-Apim-Subscription-Key', $this->config( $config, 'api_key' ) );
        $this->baseUrl( rtrim( $url, '/' ) . '/' );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        if( !$this->foundry ) {
            throw new PrismaException( 'MAI image models require the "url" of your Foundry resource' );
        }

        $request = ['model' => $this->modelName( 'MAI-Image-2.7' ), 'prompt' => $prompt];

        if( $images )
        {
            $request = $this->payload( $request + $this->allowed( $options, ['auto_aspect_ratio', 'web_grounding'] ), ['image' => $images] );
            $response = $this->client()->post( 'mai/v1/images/edits', ['multipart' => $request] );

            return $this->toFileResponse( $response );
        }

        $request += $this->resize(
            $this->allowed( $options, ['auto_aspect_ratio', 'background', 'size', 'web_grounding'] ),
            fn( int $width, int $height ) => min( $width, $height ) >= 768,
            fn( string $native, int $width, int $height ) => ['width' => $width, 'height' => $height]
        );

        $response = $this->client()->post( 'mai/v1/images/generations', ['json' => $request] );

        return $this->toFileResponse( $response );
    }


    public function recognize( Image $image, array $options = [] ) : TextResponse
    {
        $query = ['api-version' => '2024-02-01', 'features' => 'read'] + $this->allowed( $options, ['model-version'] );

        $request = $image->url()
            ? ['json' => ['url' => $image->url()]]
            : ['headers' => ['Content-Type' => 'application/octet-stream'], 'body' => $image->binary()];

        $response = $this->client()->post( 'computervision/imageanalysis:analyze', ['query' => $query] + $request );

        $this->validate( $response );

        /** @var array<string, mixed> */
        $data = $this->fromJson( $response );

        /** @var array<int, array<string, mixed>> */
        $blocks = $data['readResult']['blocks'] ?? [];

        return TextResponse::fromText( implode( "\n\n", array_map( fn( $block ) => $this->lines( $block ), $blocks ) ) )
            ->withStructured( $blocks )
            ->withMeta( array_intersect_key( $data, ['metadata' => true, 'modelVersion' => true] ) );
    }


    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->imagine( $prompt, [$image], $options );
    }


    /**
     * Returns the text lines of a recognized block.
     *
     * @param array<string, mixed> $block Recognized text block
     * @return string Lines separated by newlines
     */
    private function lines( array $block ) : string
    {
        /** @var array<int, array<string, mixed>> */
        $lines = $block['lines'] ?? [];

        return implode( "\n", array_map( fn( $line ) => is_string( $line['text'] ?? null ) ? $line['text'] : '', $lines ) );
    }
}
