<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Vectorize;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Alibaba as Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Psr\Http\Message\ResponseInterface;


class Alibaba extends Base implements Imagine, Vectorize
{
    use HasImageSize;

    // Sizes supported by Qwen image models before 2.0, the other models support any size
    private const SIZES = ['1664*928', '1472*1104', '1328*1328', '1104*1472', '928*1664'];

    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $model = $this->modelName( 'wan2.7-image-pro' );
        $allowed = $this->imagineOptions( (string) $model, $options );
        $content = [['text' => $prompt]];

        foreach( $images as $image ) {
            $content[] = ['image' => $image->uri()];
        }

        $request = [
            'model' => $model,
            'input' => [
                'messages' => [[
                    'role' => 'user',
                    'content' => $content
                ]]
            ]
        ];

        if( !empty( $allowed ) ) {
            $request['parameters'] = $allowed;
        }

        $response = $this->client()->post( 'api/v1/services/aigc/multimodal-generation/generation', ['json' => $request] );

        return $this->toFileResponse( $response );
    }


    public function vectorize( array $images, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $allowed = $this->allowed( $options, ['output_type', 'instruct'] );

        $contents = [];

        foreach( $images as $image ) {
            $contents[] = ['image' => $image->uri()];
        }

        $request = [
            'model' => $this->modelName( 'tongyi-embedding-vision-plus' ),
            'input' => [
                'contents' => $contents
            ]
        ];

        if( $size ) {
            $allowed['dimension'] = $size;
        }

        if( !empty( $allowed ) ) {
            $request['parameters'] = $allowed;
        }

        $response = $this->client()->post( 'api/v1/services/embeddings/multimodal-embedding/multimodal-embedding', ['json' => $request] );

        $data = $this->json( $response );

        /** @var array<string, mixed> $output */
        $output = $data['output'] ?? [];
        /** @var array<int, array<string, mixed>> $embeddings */
        $embeddings = $output['embeddings'] ?? [];
        /** @var array<int, array<int, float>|null> $vectors */
        $vectors = array_map( fn( $item ) => $item['embedding'] ?? null, $embeddings );

        /** @var array<string, mixed> $usage */
        $usage = $data['usage'] ?? [];
        $used = $usage['image_tokens'] ?? 0;

        return VectorResponse::fromVectors( $vectors )
            ->withUsage( is_numeric( $used ) ? (float) $used : 0, $usage )
            ->withMeta( ['request_id' => $data['request_id'] ?? ''] );
    }


    /**
     * Returns the image generation options supported by the model.
     *
     * @param string $model Model name
     * @param array<string, mixed> $options Provider specific options
     * @return array<string, mixed> Allowed options with valid values
     */
    protected function imagineOptions( string $model, array $options ) : array
    {
        $wan = str_starts_with( $model, 'wan' );
        $wan27 = str_starts_with( $model, 'wan2.7-image' );
        $zimg = str_starts_with( $model, 'z-image' );
        $qimg2 = str_starts_with( $model, 'qwen-image-2.0' );

        $names = ['seed', 'size'];

        if( $wan27 ) {
            $names = array_merge( $names, ['bbox_list', 'color_palette', 'enable_sequential', 'n', 'thinking_mode', 'watermark'] );
        } else {
            $names[] = 'prompt_extend';

            if( !$zimg ) {
                $names = array_merge( $names, ['negative_prompt', 'n', 'watermark'] );
            }
        }

        $sizes = $qimg2 || $wan || $zimg ? null : self::SIZES;
        $allowed = $this->resize( $this->allowed( $options, $names ), $sizes, fn( $size ) => ['size' => strtr( $size, 'x', '*' )] );
        $sequential = $wan27 && ( $allowed['enable_sequential'] ?? false ) === true;

        $limit = match( true ) {
            $qimg2 => 6,
            $sequential => 12,
            $wan => 4,
            default => 1,
        };

        return $this->sanitize( $allowed, [
            'n' => range( 1, $limit ),
            'size' => $sizes,
        ] );
    }


    protected function toFileResponse( ResponseInterface $response ) : FileResponse
    {
        $data = $this->json( $response );
        $files = $this->fileResponse();

        /** @var array<string, mixed> $output */
        $output = $data['output'] ?? [];
        /** @var array<int, array<string, mixed>> $choices */
        $choices = $output['choices'] ?? [];

        foreach( $choices as $choice )
        {
            /** @var array<string, mixed> $message */
            $message = $choice['message'] ?? [];
            /** @var array<int, array<string, mixed>> $content */
            $content = $message['content'] ?? [];

            foreach( $content as $part )
            {
                if( is_string( $part['image'] ?? null ) && $part['image'] !== '' ) {
                    $files->addUrl( $part['image'], Image::class );
                }
            }
        }

        if( $files->empty() ) {
            throw new PrismaException( 'No image data found in response' );
        }

        unset( $data['output'] );

        return $files->withMeta( $data );
    }
}
