<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Background;
use Aimeos\Prisma\Contracts\Image\Describe;
use Aimeos\Prisma\Contracts\Image\Detext;
use Aimeos\Prisma\Contracts\Image\Erase;
use Aimeos\Prisma\Contracts\Image\Inpaint;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Contracts\Image\Isolate;
use Aimeos\Prisma\Contracts\Image\Repaint;
use Aimeos\Prisma\Contracts\Image\Upscale;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;
use Psr\Http\Message\ResponseInterface;


class Ideogram
    extends Base
    implements Background, Describe, Detext, Erase, Imagine, Inpaint, Isolate, Repaint, Resume, Upscale
{
    use HasImageSize;

    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Api-Key', $this->config( $config, 'api_key' ) );
        $this->baseUrl( 'https://api.ideogram.ai' );

        $this->pollTimeout( $config );
    }


    public function background( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );
        $allowed = $this->allowed( $options, ['rendering_speed'] );
        $allowed = $this->sanitize( $allowed, $this->options() );

        $request = $this->multipart( ['prompt' => $prompt] + $allowed, ['image' => $image] );
        $response = $this->client()->post( 'v2/image/replace-background/ideogram-3', ['multipart' => $request] );

        return $this->toAsyncResponse( $response );
    }


    public function describe( Image $image, ?string $lang = null, array $options = [] ) : TextResponse
    {
        $this->rejectAsync( $options );
        $request = $this->multipart( [], ['image' => $image] );
        $response = $this->client()->post( 'v2/image/describe/ideogram-4', ['multipart' => $request] );

        $this->validate( $response );

        /** @var array<string, mixed> $result */
        $result = $this->fromJson( $response );
        $jsonPrompt = $result['json_prompt'] ?? null;

        if( !is_array( $jsonPrompt ) || !is_string( $jsonPrompt['high_level_description'] ?? null ) ) {
            throw new PrismaException( 'No image description found in response' );
        }

        return TextResponse::fromText( $jsonPrompt['high_level_description'] )
            ->withStructured( $jsonPrompt )
            ->withMeta( $result );
    }


    public function detext( Image $image, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );
        $allowed = $this->allowed( $options, ['prompt', 'seed'] );

        $request = $this->multipart( $allowed, ['image' => $image] );
        $response = $this->client()->post( 'v2/design/layerize/ideogram-3', ['multipart' => $request] );

        $this->validate( $response );

        /** @var array<string, mixed> $result */
        $result = $this->fromJson( $response );
        $item = is_array( $result['data'] ?? null ) ? reset( $result['data'] ) : null;
        $url = is_array( $item ) ? $item['base_image_url'] ?? null : null;

        if( !is_array( $item ) || !is_string( $url ) || $url === '' ) {
            throw new PrismaException( 'No image data found in response' );
        }

        return $this->fileResponse()->addUrl( $url, Image::class )
            ->withMeta( $item + array_diff_key( $result, ['data' => true] ) );
    }


    public function erase( Image $image, Image $mask, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );
        $allowed = $this->allowed( $options, ['seed'] );

        $request = $this->multipart( $allowed, ['image' => $image, 'mask' => $mask] );
        $response = $this->client()->post( 'v2/image/remove-object/ideogram-1', ['multipart' => $request] );

        return $this->toAsyncResponse( $response );
    }


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $async = ( $options['async'] ?? false ) === true;
        unset( $options['async'] );

        if( ( $options['transparent'] ?? false ) === true )
        {
            if( $images ) {
                throw new BadRequestException( 'Transparent generation does not support reference images; generate the image first, then call isolate()' );
            }

            return $this->generateTransparent( $prompt, $options, $async );
        }

        $v3options = $this->allowed( $options, [
            'aspect_ratio', 'character_reference_images', 'character_reference_mask', 'color_palette',
            'negative_prompt', 'style_codes', 'style_preset', 'style_type'
        ] );
        $v3options = $this->sanitize( $v3options, $this->options() );

        if( empty( $images ) && empty( $v3options ) ) {
            return $this->generate( $prompt, $options, $async );
        }

        return $this->generateV3( $prompt, $images, $options, $async );
    }


    public function inpaint( Image $image, Image $mask, string $prompt, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );
        $allowed = $this->allowed( $options, [
            'magic_prompt', 'rendering_speed', 'seed', 'style_codes', 'style_preset', 'style_type'
        ] );
        $allowed = $this->sanitize( $allowed, $this->options() );
        $files = $this->toFiles( $options, ['character_reference_images', 'character_reference_mask', 'style_reference_images'] );

        $request = $this->multipart( ['prompt' => $prompt] + $allowed, ['image' => $image, 'mask' => $mask] + $files );
        $response = $this->client()->post( 'v2/image/inpaint/' . $this->variant( $options ), ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    public function isolate( Image $image, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );
        $request = $this->multipart( [], ['image' => $image] );
        $response = $this->client()->post( 'v2/image/remove-background/ideogram-1', ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    public function repaint( Image $image, string $prompt, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );

        if( ( $options['transparent'] ?? false ) === true ) {
            return $this->edit( $image, $prompt, $options );
        }

        $v3options = $this->allowed( $options, [
            'aspect_ratio', 'character_reference_images', 'character_reference_mask', 'color_palette',
            'magic_prompt', 'negative_prompt', 'seed', 'style_codes', 'style_preset',
            'style_reference_images', 'style_type'
        ] );
        $v3options = $this->sanitize( $v3options, $this->options() );

        if( empty( $v3options ) ) {
            return $this->remix( $image, $prompt, $options );
        }

        return $this->remixV3( $image, $prompt, $options );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), 2, $this->pollTimeout, $jobId )
            ->withMeta( ['generation_id' => $jobId] );
    }


    public function upscale( Image $image, int $factor, array $options = [] ) : FileResponse
    {
        $this->rejectAsync( $options );

        if( !in_array( $factor, [2, 4, 8], true ) ) {
            throw new BadRequestException( 'Ideogram upscale factor must be 2, 4, or 8' );
        }

        $allowed = $this->allowed( $options, ['seed'] );

        $request = $this->multipart( ['upscale_factor' => 'x' . $factor] + $allowed, ['image' => $image] );
        $response = $this->client()->post( 'v2/image/upscale/auto', ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    /**
     * Edits the image with a transparent background using the edit endpoint.
     *
     * Ideogram API v2 has no transparent edit endpoint yet, so this still uses POST /v1/edit.
     *
     * @param Image $image Input image
     * @param string $prompt Edit instruction
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Edited images
     */
    protected function edit( Image $image, string $prompt, array $options ) : FileResponse
    {
        $allowed = $this->transparentOptions( $options, [
            'aspect_ratio', 'magic_prompt', 'num_images', 'resolution', 'seed'
        ] );
        $allowed = $this->sanitize( $allowed, $this->options() );

        if( isset( $allowed['aspect_ratio'], $allowed['resolution'] ) ) {
            throw new BadRequestException( 'Transparent repaint cannot combine aspect_ratio and resolution' );
        }

        // API v1 expects upper case enum values
        if( isset( $allowed['magic_prompt'] ) ) {
            $allowed['magic_prompt'] = strtoupper( $allowed['magic_prompt'] );
        }

        // The edit endpoint expects the repeated field "images", not "image" or "images[0]".
        $request = $this->multipart( ['prompt' => $prompt, 'transparent_background' => true] + $allowed, ['images' => $image] );
        $response = $this->client()->post( 'v1/edit', ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    /**
     * Maps completed synchronous or asynchronous generation data to image files.
     *
     * @param array<string, mixed> $result Decoded generation result
     * @return FileResponse Generated images with their description and metadata
     * @throws FailedException If the generation contains no images
     */
    protected function fromResult( array $result ) : FileResponse
    {
        $files = $this->fileResponse();
        $first = [];

        $dataItems = $result['data'] ?? [];

        foreach( is_array( $dataItems ) ? $dataItems : [] as $item )
        {
            if( is_array( $item ) && is_string( $item['url'] ?? null ) && $item['url'] !== '' ) {
                $files->addUrl( $item['url'], Image::class );
                $first = $first ?: $item;
            }
        }

        if( $files->empty() ) {
            throw new FailedException( 'No image data found in response' );
        }

        $prompt = $first['prompt'] ?? null;

        return $files->withDescription( is_string( $prompt ) ? $prompt : null )
            ->withMeta( $first + array_diff_key( $result, ['data' => true] ) );
    }


    /**
     * Generates images with Ideogram 4.0.
     *
     * @param string $prompt Prompt describing the image
     * @param array<string, mixed> $options Provider specific options
     * @param bool $async TRUE to poll the generation
     * @return FileResponse Generated images
     */
    protected function generate( string $prompt, array $options, bool $async ) : FileResponse
    {
        $options = $this->resize( $options, $this->v4Options()['resolution'], fn( $size ) => ['resolution' => $size] );
        $allowed = $this->allowed( $options, [
            'enable_copyright_detection', 'magic_prompt', 'rendering_speed', 'resolution', 'seed'
        ] );
        $allowed = $this->sanitize( $allowed, $this->v4Options() );

        $request = ['prompt' => $prompt] + $allowed + ( $async ? ['async' => true] : [] );
        $response = $this->client()->post( 'v2/image/generate/ideogram-4', ['json' => $request] );

        return $async ? $this->toAsyncResponse( $response ) : $this->toFileResponse( $response );
    }


    /**
     * Generates images with a transparent background with Ideogram 4.0.
     *
     * @param string $prompt Prompt describing the image
     * @param array<string, mixed> $options Provider specific options
     * @param bool $async TRUE to poll the generation
     * @return FileResponse Generated images
     */
    protected function generateTransparent( string $prompt, array $options, bool $async ) : FileResponse
    {
        $ratios = [
            'auto', '1x4', '1x3', '1x2', '9x16', '10x16', '2x3', '3x4', '4x5',
            '1x1', '5x4', '4x3', '3x2', '16x10', '16x9', '2x1', '3x1', '4x1'
        ];
        $options = $this->resize( $options, $ratios, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $allowed = $this->transparentOptions( $options, [
            'aspect_ratio', 'enable_copyright_detection', 'magic_prompt', 'output_resolution', 'rendering_speed', 'seed'
        ] );
        $allowed = $this->sanitize( $allowed, [
            'aspect_ratio' => $ratios,
            'magic_prompt' => $this->v4Options()['magic_prompt'],
            'output_resolution' => ['1k', '2k', '4k', '8k'],
            'rendering_speed' => $this->v4Options()['rendering_speed'],
        ] );

        $request = ['prompt' => $prompt] + $allowed + ( $async ? ['async' => true] : [] );
        $response = $this->client()->post( 'v2/image/generate/ideogram-4-transparent', ['json' => $request] );

        return $async ? $this->toAsyncResponse( $response ) : $this->toFileResponse( $response );
    }


    /**
     * Generates images with Ideogram 3.0 for reference images and style options.
     *
     * @param string $prompt Prompt describing the image
     * @param array<int, Image> $images Style reference images
     * @param array<string, mixed> $options Provider specific options
     * @param bool $async TRUE to poll the generation
     * @return FileResponse Generated images
     */
    protected function generateV3( string $prompt, array $images, array $options, bool $async ) : FileResponse
    {
        $options = $this->resize( $options, $this->options()['resolution'], fn( $size ) => ['resolution' => $size] );
        $allowed = $this->allowed( $options, [
            'aspect_ratio', 'color_palette', 'magic_prompt', 'negative_prompt', 'rendering_speed',
            'resolution', 'seed', 'style_codes', 'style_preset', 'style_type'
        ] );
        $allowed = $this->sanitize( $allowed, $this->options() ) + ( $async ? ['async' => true] : [] );
        $files = $this->toFiles( $options, ['character_reference_images', 'character_reference_mask'] );

        $request = $this->multipart( ['prompt' => $prompt] + $allowed, ['style_reference_images' => $images] + $files );
        $response = $this->client()->post( 'v2/image/generate/' . $this->variant( $options ), ['multipart' => $request] );

        return $async ? $this->toAsyncResponse( $response ) : $this->toFileResponse( $response );
    }


    /**
     * Builds multipart form data with repeated field names for lists.
     *
     * Ideogram API v2 ignores indexed field names like "style_reference_images[0]".
     *
     * @param array<string, mixed> $options Request options
     * @param array<string, Image|array<int, Image>> $files Files to upload
     * @return array<int, array<string, mixed>> Multipart form data
     */
    protected function multipart( array $options, array $files = [] ) : array
    {
        $data = [];

        foreach( $options as $name => $value )
        {
            foreach( is_array( $value ) && array_is_list( $value ) ? $value : [$value] as $entry )
            {
                if( $entry !== null ) {
                    $data[] = ['name' => $name, 'contents' => $this->value( $entry )];
                }
            }
        }

        foreach( $files as $name => $list )
        {
            foreach( is_array( $list ) ? $list : [$list] as $file ) {
                $data = array_merge( $data, $this->payload( [], [$name => $file] ) );
            }
        }

        return $data;
    }


    /**
     * Returns the list of available options and their possible values.
     *
     * @return array<string, array<int, mixed>|null> List of option names and their possible values
     */
    protected function options() : array
    {
        return [
            'aspect_ratio' => [
                '1x3', '3x1', '1x2', '2x1', '9x16', '16x9', '10x16', '16x10',
                '2x3', '3x2', '3x4', '4x3', '4x5', '5x4', '1x1'
            ],
            'magic_prompt' => ['auto', 'on', 'off'],
            'rendering_speed' => ['turbo', 'default', 'quality'],
            'style_preset' => [
                '80s_illustration', '90s_nostalgia', 'abstract_organic', 'analog_nostalgia', 'art_brut',
                'art_deco', 'art_poster', 'aura', 'avant_garde', 'bauhaus', 'blueprint', 'blurry_motion',
                'bright_art', 'c4d_cartoon', 'childrens_book', 'collage', 'coloring_book_i', 'coloring_book_ii',
                'cubism', 'dark_aura', 'doodle', 'double_exposure', 'dramatic_cinema', 'editorial',
                'emotional_minimal', 'ethereal_party', 'expired_film', 'flat_art', 'flat_vector', 'forest_reverie',
                'geo_minimalist', 'glass_prism', 'golden_hour', 'graffiti_i', 'graffiti_ii', 'halftone_print',
                'high_contrast', 'hippie_era', 'iconic', 'japandi_fusion', 'jazzy', 'long_exposure',
                'magazine_editorial', 'minimal_illustration', 'mixed_media', 'monochrome', 'nightlife',
                'oil_painting', 'old_cartoons', 'paint_gesture', 'pop_art', 'retro_etching', 'riviera_pop',
                'spotlight_80s', 'stylized_red', 'surreal_collage', 'travel_poster', 'vintage_geo',
                'vintage_poster', 'watercolor', 'weird', 'woodblock_print'
            ],
            'style_type' => ['auto', 'general', 'realistic', 'design', 'custom', 'fiction', 'stylized'],
            'resolution' => [
                '512x1536', '576x1408', '576x1472', '576x1536', '640x1344', '640x1408', '640x1472',
                '640x1536', '704x1152', '704x1216', '704x1280', '704x1344', '704x1408', '704x1472',
                '736x1312', '768x1088', '768x1216', '768x1280', '768x1344', '800x1280', '832x960',
                '832x1024', '832x1088', '832x1152', '832x1216', '832x1248', '864x1152', '896x960',
                '896x1024', '896x1088', '896x1120', '896x1152', '960x832', '960x896', '960x1024',
                '960x1088', '1024x832', '1024x896', '1024x960', '1024x1024', '1088x768', '1088x832',
                '1088x896', '1088x960', '1120x896', '1152x704', '1152x832', '1152x864', '1152x896',
                '1216x704', '1216x768', '1216x832', '1248x832', '1280x704', '1280x768', '1280x800',
                '1312x736', '1344x640', '1344x704', '1344x768', '1408x576', '1408x640', '1408x704',
                '1472x576', '1472x640', '1472x704', '1536x512', '1536x576', '1536x640'
            ]
        ];
    }


    /**
     * Returns a closure that polls an Ideogram generation.
     *
     * @param string $id Generation ID
     * @return \Closure Polling closure populating the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $file ) use ( $id ) : bool {
            $response = $this->client()->get( 'v2/generations/' . rawurlencode( $id ) );
            $this->validate( $response );
            $result = $this->fromJson( $response );
            $file->withMeta( ['generation_id' => $id] + $result );

            if( ( $result['status'] ?? null ) === 'pending' ) {
                return false;
            }

            if( ( $result['status'] ?? null ) === 'failed' ) {
                $reason = $result['failure_reason'] ?? null;
                throw new FailedException( 'Ideogram generation failed' . ( is_string( $reason ) ? ': ' . $reason : '' ) );
            }

            if( ( $result['status'] ?? null ) !== 'completed' ) {
                throw new PrismaException( 'Unknown Ideogram generation status' );
            }

            $generated = $this->fromResult( $result );

            foreach( $generated->files() as $image ) {
                $file->add( $image );
            }

            $file->withDescription( $generated->description() )
                ->withMeta( ['generation_id' => $id] + $result + $generated->meta()->all() );

            return true;
        };
    }


    /**
     * Rejects async requests for methods without a pollable endpoint.
     *
     * @param array<string, mixed> $options Provider specific options
     */
    protected function rejectAsync( array $options ) : void
    {
        if( ( $options['async'] ?? false ) === true ) {
            throw new BadRequestException( 'Async is only supported by Ideogram imagine()' );
        }
    }


    /**
     * Remixes the image with Ideogram 4.0.
     *
     * @param Image $image Input image
     * @param string $prompt Editing instruction
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Remixed images
     */
    protected function remix( Image $image, string $prompt, array $options ) : FileResponse
    {
        $allowed = $this->allowed( $options, [
            'enable_copyright_detection', 'image_weight', 'rendering_speed', 'resolution'
        ] );
        $allowed = $this->sanitize( $allowed, $this->v4Options() );

        $request = $this->multipart( ['prompt' => $prompt] + $allowed, ['image' => $image] );
        $response = $this->client()->post( 'v2/image/remix/ideogram-4', ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    /**
     * Remixes the image with Ideogram 3.0 for reference images and style options.
     *
     * @param Image $image Input image
     * @param string $prompt Prompt describing the result
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Remixed images
     */
    protected function remixV3( Image $image, string $prompt, array $options ) : FileResponse
    {
        $allowed = $this->allowed( $options, [
            'aspect_ratio', 'color_palette', 'image_weight', 'magic_prompt', 'negative_prompt', 'rendering_speed',
            'resolution', 'seed', 'style_codes', 'style_preset', 'style_type'
        ] );
        $allowed = $this->sanitize( $allowed, $this->options() );
        $files = $this->toFiles( $options, ['character_reference_images', 'character_reference_mask', 'style_reference_images'] );

        $request = $this->multipart( ['prompt' => $prompt] + $allowed, ['image' => $image] + $files );
        $response = $this->client()->post( 'v2/image/remix/' . $this->variant( $options ), ['multipart' => $request] );

        return $this->toFileResponse( $response );
    }


    /**
     * Removes options with invalid values.
     *
     * Ideogram API v2 only accepts lower case enum values, so values like "TURBO" are converted first.
     *
     * @param array<string, mixed> $options Options to sanitize
     * @param array<string, array<int, mixed>|null> $allowed Map of option names to valid values
     * @return array<string, mixed> Sanitized options
     */
    protected function sanitize( array $options, array $allowed ) : array
    {
        foreach( $allowed as $name => $values )
        {
            if( is_array( $values ) && is_string( $options[$name] ?? null ) ) {
                $options[$name] = strtolower( $options[$name] );
            }
        }

        return parent::sanitize( $options, $allowed );
    }


    /**
     * Converts an accepted generation into a deferred FileResponse.
     *
     * @param ResponseInterface $response Guzzle HTTP response
     * @return FileResponse File response that polls its own generation
     */
    protected function toAsyncResponse( ResponseInterface $response ) : FileResponse
    {
        $this->validate( $response );
        $result = $this->fromJson( $response );
        $id = $result['generation_id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            throw new FailedException( 'No generation ID found in response' );
        }

        return $this->resume( $id );
    }


    /**
     * Converts the HTTP response into a FileResponse instance.
     *
     * @param ResponseInterface $response Guzzle HTTP response
     * @return FileResponse File response instance
     */
    protected function toFileResponse( ResponseInterface $response ) : FileResponse
    {
        $this->validate( $response );

        return $this->fromResult( $this->fromJson( $response ) );
    }


    /**
     * Converts the given options into a list of files.
     *
     * @param array<string, mixed> $options Associative list of name/value pairs
     * @param array<string> $names List of option names to convert
     * @return array<string, array<int, Image>> Associative list of file name/Image instances
     */
    protected function toFiles( array $options, array $names ) : array
    {
        $files = [];

        foreach( $names as $name )
        {
            foreach( (array) ( $options[$name] ?? [] ) as $file ) {
                if( $file instanceof Image ) {
                    $files[$name][] = $file;
                }
            }
        }

        return $files;
    }


    /**
     * Validates options for transparent endpoints.
     *
     * @param array<string, mixed> $options Provider specific options
     * @param array<string> $names Supported option names
     * @return array<string, mixed> Options to send to Ideogram
     */
    protected function transparentOptions( array $options, array $names ) : array
    {
        unset( $options['transparent'], $options['async'] );
        $allowed = $this->allowed( $options, $names );
        $unsupported = array_diff_key( $options, $allowed );

        if( $unsupported ) {
            throw new BadRequestException( 'Unsupported options with transparent=true: ' . implode( ', ', array_keys( $unsupported ) ) );
        }

        return array_filter( $allowed, fn( $value ) => $value !== null );
    }


    /**
     * Returns the options supported by Ideogram 4.0 endpoints.
     *
     * @return array<string, array<int, mixed>|null> List of option names and their possible values
     */
    protected function v4Options() : array
    {
        return [
            'magic_prompt' => ['auto', 'on', 'off'],
            'rendering_speed' => ['turbo', 'default', 'quality'],
            'resolution' => [
                '2048x2048', '1440x2880', '2880x1440', '1664x2496', '2496x1664', '1792x2240', '2240x1792',
                '1440x2560', '2560x1440', '1600x2560', '2560x1600', '1728x2304', '2304x1728', '1296x3168',
                '3168x1296', '1152x2944', '2944x1152', '1248x3328', '3328x1248', '1280x3072', '3072x1280',
                '1024x3072', '3072x1024', '1024x1024', '896x1120', '1120x896', '864x1152', '1152x864',
                '832x1248', '1248x832', '800x1280', '1280x800', '720x1280', '1280x720', '720x1440',
                '1440x720', '512x1536', '1536x512'
            ],
        ];
    }


    protected function validate( ResponseInterface $response ) : void
    {
        if( $response->getStatusCode() === 422 )
        {
            throw new \Aimeos\Prisma\Exceptions\ForbiddenException( $this->errorMessage( $this->errorData( $response ) ) ?? $response->getReasonPhrase() );
        }

        parent::validate( $response );
    }


    /**
     * Returns the Ideogram 3.0 model of the endpoint path.
     *
     * Character reference images are only supported by the separate character endpoints.
     *
     * @param array<string, mixed> $options Provider specific options
     * @return string Model name used in the endpoint path
     */
    protected function variant( array $options ) : string
    {
        return empty( $options['character_reference_images'] ) ? 'ideogram-3' : 'ideogram-3-character';
    }


    /**
     * Encodes a multipart form value.
     *
     * @param mixed $value Option value
     * @return string Encoded value
     */
    private function value( mixed $value ) : string
    {
        return match( true ) {
            is_bool( $value ) => $value ? 'true' : 'false',
            is_scalar( $value ) => (string) $value,
            default => (string) json_encode( $value ),
        };
    }
}
