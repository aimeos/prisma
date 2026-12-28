<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Concerns\GeneratesVideo;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Providers\Base;
use Aimeos\Prisma\Responses\FileResponse;


class Minimax extends Base implements Imagine, Resume
{
    use GeneratesVideo;


    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.minimax.io' ) );
    }


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $response = $this->client()->post( 'v2/video_generation', [
            'json' => $this->request( $prompt, $media, $options ),
        ] );
        $data = $this->json( $response );

        return $this->resume( $this->newJobId( $data['task_id'] ?? null, $data, 'MiniMax' ) );
    }


    public function resume( string $jobId ) : FileResponse
    {
        $jobId = $this->jobId( $jobId );

        return $this->asyncResponse( $this->poll( $jobId ), 5, jobId: $jobId );
    }


    /**
     * Builds the MiniMax prompt and media content list.
     *
     * @param string $prompt Video prompt
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<int, array<string, mixed>> Content entries
     */
    protected function contents( string $prompt, array $media ) : array
    {
        $content = [['type' => 'text', 'text' => $prompt]];
        $start = $media['start'] ?? null;

        // first and last frames can't be combined with references
        if( $start instanceof Image )
        {
            $content[] = $this->mediaEntry( $start, 'first_frame' );

            if( ( $media['end'] ?? null ) instanceof Image ) {
                $content[] = $this->mediaEntry( $media['end'], 'last_frame' );
            }

            return $content;
        }

        $references = $this->refs( $media );

        foreach( $references as $reference )
        {
            if( $reference instanceof Image ) {
                $content[] = $this->mediaEntry( $reference, 'reference_image' );
            } elseif( $reference instanceof Video ) {
                $content[] = $this->mediaEntry( $reference, 'reference_video' );
            } elseif( $reference instanceof Audio ) {
                $content[] = $this->mediaEntry( $reference, 'reference_audio' );
            }
        }

        return $content;
    }


    /**
     * Returns a closure that polls a MiniMax generation task.
     *
     * @param string $id Task identifier
     * @return \Closure Polling closure that populates the file response
     */
    protected function poll( string $id ) : \Closure
    {
        return function( FileResponse $result ) use ( $id ) : bool {
            $response = $this->client()->get( 'v2/query/video_generation/' . rawurlencode( $id ) );
            $data = $this->json( $response );
            /** @var array<string, mixed> $task */
            $task = is_array( $data['task'] ?? null ) ? $data['task'] : [];
            $status = $task['status'] ?? null;

            $result->withMeta( $task );

            if( in_array( $status, ['failed', 'cancelled'], true ) ) {
                $this->videoFailed( $this->errorMessage( $task ) ?: $status );
            }

            if( $status !== 'succeeded' ) {
                return false;
            }

            return $this->addVideos( $result, $task['content']['url'] ?? null );
        };
    }


    /**
     * Builds the MiniMax video generation request.
     *
     * @param string $prompt Video prompt
     * @param array<string, mixed> $media Input media by semantic role
     * @param array<string, mixed> $options Generation options
     * @return array<string, mixed> Request payload
     */
    protected function request( string $prompt, array $media, array $options ) : array
    {
        $request = [
            'model' => $this->modelName( 'MiniMax-H3' ),
            'content' => $this->contents( $prompt, $media ),
            'resolution' => $options['resolution'] ?? '768P',
            'duration' => $options['duration'] ?? 6,
        ] + $this->mapOptions( $options, [
            'aspectRatio' => 'ratio',
            'audio' => 'generate_audio',
            'extra' => 'extra',
        ] );

        // text to video requires an explicit aspect ratio
        if( !isset( $request['ratio'] ) && count( $request['content'] ) === 1 ) {
            $request['ratio'] = '16:9';
        }

        return $request;
    }
}
