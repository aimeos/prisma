<?php

namespace Aimeos\Prisma\Providers\Video;

use Aimeos\Prisma\Concerns\GeneratesVideo;
use Aimeos\Prisma\Contracts\Resume;
use Aimeos\Prisma\Contracts\Video\Imagine;
use Aimeos\Prisma\Exceptions\PrismaException;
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
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.minimax.io' ) );
    }


    public function imagine( string $prompt, array $media = [], array $options = [] ) : FileResponse
    {
        $response = $this->client()->post( 'v2/video_generation', [
            'json' => $this->request( $prompt, $media, $options ),
        ] );
        $this->validate( $response );

        /** @var array<string, mixed> $data */
        $data = $this->fromJson( $response );
        $id = $data['task_id'] ?? null;

        if( !is_string( $id ) || $id === '' ) {
            $this->videoFailed( $this->errorMessage( $data ) );
        }

        return $this->resume( $id );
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
            $content[] = $this->media( $start, 'first_frame' );

            if( ( $media['end'] ?? null ) instanceof Image ) {
                $content[] = $this->media( $media['end'], 'last_frame' );
            }

            return $content;
        }

        $references = is_array( $media['references'] ?? null ) ? $media['references'] : [];

        foreach( $references as $reference )
        {
            if( $reference instanceof Image ) {
                $content[] = $this->media( $reference, 'reference_image' );
            } elseif( $reference instanceof Video ) {
                $content[] = $this->media( $reference, 'reference_video' );
            } elseif( $reference instanceof Audio ) {
                $content[] = $this->media( $reference, 'reference_audio' );
            }
        }

        return $content;
    }


    /**
     * Builds a MiniMax content entry for a media file.
     *
     * @param Audio|Image|Video $file Media file
     * @param string $role MiniMax media role
     * @return array<string, mixed> Content entry
     */
    protected function media( Audio|Image|Video $file, string $role ) : array
    {
        $type = match( true ) {
            $file instanceof Image => 'image_url',
            $file instanceof Video => 'video_url',
            default => 'audio_url',
        };

        return [
            'type' => $type,
            $type => ['url' => $file->uri()],
            'role' => $role,
        ];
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
            $this->validate( $response );

            /** @var array<string, mixed> $data */
            $data = $this->fromJson( $response );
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

            /** @var array<string, mixed> $output */
            $output = is_array( $task['content'] ?? null ) ? $task['content'] : [];
            $url = $output['url'] ?? null;

            if( !is_string( $url ) || $url === '' ) {
                $this->videoFailed();
            }

            $result->addUrl( $url, Video::class, 'video/mp4' );
            return true;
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
        ];
        $map = [
            'aspectRatio' => 'ratio',
            'audio' => 'generate_audio',
            'extra' => 'extra',
        ];

        foreach( $map as $source => $target ) {
            if( isset( $options[$source] ) ) {
                $request[$target] = $options[$source];
            }
        }

        // text to video requires an explicit aspect ratio
        if( !isset( $request['ratio'] ) && count( $request['content'] ) === 1 ) {
            $request['ratio'] = '16:9';
        }

        return $request;
    }
}
