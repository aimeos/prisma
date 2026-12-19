<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Concerns\GeneratesVideo;
use Aimeos\Prisma\Contracts\Cancel;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Contracts\Video\Describe;
use Aimeos\Prisma\Contracts\Video\Extend;
use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Contracts\Video\Repaint;
use Aimeos\Prisma\Contracts\Video\Uncrop;
use Aimeos\Prisma\Exceptions\NotFoundException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Alibaba as Base;
use Aimeos\Prisma\Responses\FileResponse;
use Aimeos\Prisma\Responses\TextResponse;


class Alibaba extends Base implements Cancel, Describe, Extend, Imagine, Repaint, Resume, Uncrop
{
    use GeneratesVideo;


    public function __construct( array $config )
    {
        parent::__construct( $config );
        $this->pollTimeout( $config );
    }


    /**
     * Cancels a queued task; running tasks can't be canceled anymore.
     *
     * @param string $jobId Task ID returned by jobId()
     * @return void
     */
    public function cancel( string $jobId ) : void
    {
        $jobId = $this->jobId( $jobId );

        $response = $this->client()->post( 'api/v1/tasks/' . rawurlencode( $jobId ) . '/cancel' );
        $this->validate( $response );
    }


    public function describe( Video $video, ?string $lang = null, array $options = [] ) : TextResponse
    {
        $content = [[
            'type' => 'video_url',
            'video_url' => ['url' => $video->uri()]
                + $this->allowed( $options, ['fps'] ),
        ] + $this->allowed( $options, ['min_pixels', 'max_pixels', 'total_pixels'] ), [
            'type' => 'text',
            'text' => $this->summary( $lang ),
        ]];

        return $this->completions(
            'compatible-mode/v1/chat/completions',
            'qwen3.7-plus',
            $this->messages( $content ),
            $this->allowed( $options, ['temperature', 'top_p', 'top_k'] )
        );
    }


    public function extend( Video $video, string $prompt, array $options = [] ) : FileResponse
    {
        $media = [['type' => 'reference_video', 'url' => $video->uri()]];

        return $this->submit( $this->request( $prompt, $media, $options ) );
    }


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        return $this->submit( $this->request( $prompt, $this->media( $media ), $options ) );
    }


    public function repaint( Video $video, string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        [$media, $options] = $this->repaintArguments( $media, $options );

        $references = is_array( $media['references'] ?? null ) ? $media['references'] : [];
        $media = array_merge( [['type' => 'reference_video', 'url' => $video->uri()]], $this->references( $references ) );

        return $this->submit( $this->request( $prompt, $media, $options ) );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), 5, $this->pollTimeout, $jobId );
    }


    public function uncrop( Video $video, string $prompt, float $top, float $right, float $bottom, float $left, array $options = [] ) : FileResponse
    {
        return $this->submit( $this->uncropRequest( $video, $prompt, $top, $right, $bottom, $left, $options ) );
    }


    /**
     * Submits an Alibaba video request.
     *
     * @param array<string, mixed> $request Request payload
     * @return FileResponse Deferred video response
     */
    protected function submit( array $request ) : FileResponse
    {
        $response = $this->client()->post( 'api/v1/services/aigc/video-generation/video-synthesis', [
            'headers' => ['X-DashScope-Async' => 'enable'],
            'json' => $request,
        ] );
        $this->validate( $response );

        /** @var array<string, mixed> $data */
        $data = $this->fromJson( $response );
        /** @var array<string, mixed> $output */
        $output = is_array( $data['output'] ?? null ) ? $data['output'] : [];
        $id = $output['task_id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            $this->videoFailed( $data['message'] ?? null );
        }

        return $this->resume( $id );
    }


    /**
     * Builds the Alibaba video outpainting request.
     *
     * @param Video $video Input video object
     * @param string $prompt Prompt describing the extended scene
     * @param float $top Requested fraction of the source height to add at the top; negative values are treated as 0
     * @param float $right Requested fraction of the source width to add at the right; negative values are treated as 0
     * @param float $bottom Requested fraction of the source height to add at the bottom; negative values are treated as 0
     * @param float $left Requested fraction of the source width to add at the left; negative values are treated as 0
     * @param array<string, mixed> $options Provider specific options
     * @return array<string, mixed> Request payload
     */
    protected function uncropRequest( Video $video, string $prompt, float $top, float $right, float $bottom, float $left, array $options ) : array
    {
        $edges = $this->uncropEdges( $top, $right, $bottom, $left );
        $parameters = $this->allowed( $options, ['prompt_extend', 'seed', 'watermark'] ) + [
            'top_scale' => 1 + $edges['top'],
            'right_scale' => 1 + $edges['right'],
            'bottom_scale' => 1 + $edges['bottom'],
            'left_scale' => 1 + $edges['left'],
        ];

        return [
            'model' => $this->modelName( 'wan2.1-vace-plus' ),
            'input' => [
                'function' => 'video_outpainting',
                'prompt' => $prompt,
                'video_url' => $video->uri(),
            ],
            'parameters' => $parameters,
        ];
    }


    /**
     * Maps the input media to Wan media entries.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<int, array{type: string, url: string}> Media entries
     */
    protected function media( array $media ) : array
    {
        $start = $media['start'] ?? null;
        $end = $media['end'] ?? null;

        // frames and references can't be combined, so frames take precedence
        if( $start instanceof Image )
        {
            $mapped = [['type' => 'first_frame', 'url' => $start->uri()]];

            if( $end instanceof Image ) {
                $mapped[] = ['type' => 'last_frame', 'url' => $end->uri()];
            }

            return $mapped;
        }

        return $this->references( is_array( $media['references'] ?? null ) ? $media['references'] : [] );
    }


    /**
     * Returns a closure that polls an Alibaba video task.
     *
     * @param string $id Task identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'api/v1/tasks/' . rawurlencode( $id ) );
            $this->validate( $response );

            /** @var array<string, mixed> $data */
            $data = $this->fromJson( $response );
            $result->withMeta( $data );
            /** @var array<string, mixed> $output */
            $output = is_array( $data['output'] ?? null ) ? $data['output'] : [];
            $status = $output['task_status'] ?? null;

            // task IDs expire after 24 hours, but an unknown ID isn't reported as failed job
            if( $status === 'UNKNOWN' ) {
                throw new NotFoundException( 'Alibaba task not found or expired' );
            }

            if( in_array( $status, ['FAILED', 'CANCELED'], true ) ) {
                $this->videoFailed( $output['message'] ?? null );
            }

            if( $status !== 'SUCCEEDED' ) {
                return false;
            }

            $url = $output['video_url'] ?? null;

            if( !is_string( $url ) || $url === '' ) {
                $this->videoFailed();
            }

            $result->addUrl( $url, Video::class, 'video/mp4' );
            return true;
        };
    }


    /**
     * Maps reference files to Wan media entries.
     *
     * @param array<int|string, mixed> $references Reference images, videos and audio files
     * @return array<int, array{type: string, url: string}> Media entries
     */
    protected function references( array $references ) : array
    {
        $mapped = [];

        foreach( $references as $reference )
        {
            $type = match( true ) {
                $reference instanceof Image => 'reference_image',
                $reference instanceof Video => 'reference_video',
                $reference instanceof Audio => 'reference_audio',
                default => null,
            };

            if( $type ) {
                $mapped[] = ['type' => $type, 'url' => $reference->uri()];
            }
        }

        return $mapped;
    }


    /**
     * Builds the Wan video generation request.
     *
     * @param string $prompt Video prompt
     * @param array<int, array{type: string, url: string}> $media Media entries
     * @param array<string, mixed> $options Generation options
     * @return array<string, mixed> Request payload
     */
    protected function request( string $prompt, array $media, array $options ) : array
    {
        $input = ['prompt' => $prompt];

        if( !empty( $media ) ) {
            $input['media'] = $media;
        }

        $parameters = $this->allowed( $options, ['audio', 'duration', 'prompt_extend', 'resolution', 'seed', 'watermark'] );

        if( isset( $options['aspectRatio'] ) ) {
            $parameters['ratio'] = $options['aspectRatio'];
        }

        $request = ['model' => $this->modelName( 'wan3.0-video' ), 'input' => $input];

        if( !empty( $parameters ) ) {
            $request['parameters'] = $parameters;
        }

        return $request;
    }
}
