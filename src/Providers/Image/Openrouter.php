<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Describe;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Recognize;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Contracts\Image\Vectorize;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Openrouter as Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Psr\Http\Message\ResponseInterface;


class Openrouter extends Base implements Describe, Imagine, Recognize, Repaint, Vectorize
{
    use HasImageSize;

    public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
    {
        return $this->understand( $image, $this->summary( $lang ), $options );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $allowed = $this->allowed( $options, [
            'background', 'n', 'output_compression', 'output_format', 'provider',
            'quality', 'resolution', 'seed', 'size', 'user'
        ] );
        $allowed = $this->resize( $allowed );

        if( isset( $options['aspectRatio'] ) ) {
            $allowed['aspect_ratio'] = $options['aspectRatio'];
        }

        if( $images ) {
            $allowed['input_references'] = array_map( fn( Image $image ) => [
                'type' => 'image_url',
                'image_url' => ['url' => $image->uri()],
            ], $images );
        }

        $request = [
            'model' => $this->modelName( 'openai/gpt-image-2.6-sunburst' ),
            'prompt' => $prompt,
        ] + $allowed;
        $response = $this->client()->post( 'api/v1/images', ['json' => $request] );

        return $this->toFileResponse( $response );
    }


    public function recognize( Image $image, array $options = [] ) : TextResponse
    {
        return $this->understand( $image, $this->extraction(), $options );
    }


    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        return $this->imagine( $prompt, [$image], $options );
    }


    public function vectorize( array $images, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $inputs = array_map( fn( Image $image ) => [
            'content' => [[
                'type' => 'image_url',
                'image_url' => ['url' => $image->uri()],
            ]],
        ], $images );
        $options = $this->allowed( $options, ['encoding_format', 'input_type', 'provider', 'user'] );

        return $this->embeddings(
            'api/v1/embeddings', 'voyageai/voyage-multimodal-3.5',
            $inputs, $size, $options
        );
    }


    /**
     * Converts the OpenRouter response into a file response.
     *
     * @param ResponseInterface $response HTTP response
     * @return FileResponse Generated images
     */
    protected function toFileResponse( ResponseInterface $response ) : FileResponse
    {
        $data = $this->json( $response );
        /** @var array<int, array<string, mixed>> $items */
        $items = is_array( $data['data'] ?? null ) ? $data['data'] : [];
        $files = [];

        foreach( $items as $item )
        {
            $base64 = $item['b64_json'] ?? null;
            $mimeType = $item['media_type'] ?? null;

            if( is_string( $base64 ) && $base64 !== '' ) {
                $files[] = Image::fromBase64( $base64, is_string( $mimeType ) ? $mimeType : 'image/png' );
            }
        }

        if( !$files ) {
            throw new PrismaException( 'No image data found in response' );
        }

        /** @var array<string, mixed> $usage */
        $usage = is_array( $data['usage'] ?? null ) ? $data['usage'] : [];
        $meta = $data;
        unset( $meta['data'], $meta['usage'] );

        return FileResponse::fromFiles( $files )
            ->withUsage( $usage['total_tokens'] ?? null, $usage )
            ->withMeta( $meta );
    }
}
