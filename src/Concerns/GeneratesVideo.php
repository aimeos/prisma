<?php

namespace Aimeos\Prisma\Concerns;

use Aimeos\Prisma\Exceptions\BadRequestException;
use Aimeos\Prisma\Exceptions\FailedException;
use Aimeos\Prisma\Files\Audio;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Shared handling of requests and results of video providers.
 *
 * @phpstan-require-extends \Aimeos\Prisma\Providers\Base
 */
trait GeneratesVideo
{
    /**
     * Adds the videos of a finished job to the response.
     *
     * @param FileResponse $result Response being populated
     * @param mixed $urls Video URL or list of URLs returned by the API, invalid ones are skipped
     * @return bool Always TRUE because the job is done
     * @throws FailedException If there's no valid URL
     */
    protected function addVideos( FileResponse $result, mixed $urls ) : bool
    {
        foreach( is_array( $urls ) ? $urls : [$urls] as $url )
        {
            if( is_string( $url ) && $url !== '' ) {
                $result->addUrl( $url, Video::class, 'video/mp4' );
            }
        }

        if( $result->empty() ) {
            $this->videoFailed();
        }

        return true;
    }


    /**
     * Returns the options with the names used by the API.
     *
     * @param array<string, mixed> $options Common options
     * @param array<string, string> $map API names by option name, other options are skipped
     * @return array<string, mixed> Options with a value by API name
     */
    protected function mapOptions( array $options, array $map ) : array
    {
        $result = [];

        foreach( $map as $source => $target )
        {
            if( isset( $options[$source] ) ) {
                $result[$target] = $options[$source];
            }
        }

        return $result;
    }


    /**
     * Returns the content entries of the input media for APIs using typed URL entries.
     *
     * Start and end frames can't be combined with references and take precedence. An end frame
     * needs a start frame.
     *
     * @param array<string, mixed> $media Input media by semantic role
     * @return array<int, array<string, mixed>> Content entries
     */
    protected function mediaEntries( array $media ) : array
    {
        if( ( $start = $media['start'] ?? null ) instanceof Image )
        {
            $end = $media['end'] ?? null;

            return [
                $this->mediaEntry( $start, 'first_frame' ),
                ...( $end instanceof Image ? [$this->mediaEntry( $end, 'last_frame' )] : [] ),
            ];
        }

        $entries = [];

        foreach( $this->refs( $media ) as $file )
        {
            $role = match( true ) {
                $file instanceof Image => 'reference_image',
                $file instanceof Video => 'reference_video',
                $file instanceof Audio => 'reference_audio',
                default => null,
            };

            if( $role ) {
                $entries[] = $this->mediaEntry( $file, $role );
            }
        }

        return $entries;
    }


    /**
     * Returns the content entry of a media file for APIs using typed URL entries.
     *
     * @param File $file Audio, image or video file
     * @param string $role Media role, e.g. "first_frame"
     * @return array<string, mixed> Content entry
     */
    protected function mediaEntry( File $file, string $role ) : array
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
     * Separates semantic repaint media from legacy third-argument options.
     *
     * @param array<string, mixed> $media Reference media or legacy options
     * @param array<string, mixed> $options Provider-specific options
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} Media and options
     */
    protected function repaintArguments( array $media, array $options ) : array
    {
        if( array_key_exists( 'references', $media ) ) {
            return [$media, $options];
        }

        return [[], array_replace( $media, $options )];
    }


    /**
     * Normalizes uncrop edge expansions and rejects invalid no-op requests.
     *
     * @param float $top Requested fraction of the source height to add at the top; negative values are treated as 0
     * @param float $right Requested fraction of the source width to add at the right; negative values are treated as 0
     * @param float $bottom Requested fraction of the source height to add at the bottom; negative values are treated as 0
     * @param float $left Requested fraction of the source width to add at the left; negative values are treated as 0
     * @return array{top: float, right: float, bottom: float, left: float} Normalized edge expansions
     * @throws BadRequestException If an expansion is not finite or all expansions are zero
     */
    protected function uncropEdges( float $top, float $right, float $bottom, float $left ) : array
    {
        $edges = ['top' => $top, 'right' => $right, 'bottom' => $bottom, 'left' => $left];

        foreach( $edges as $value ) {
            if( !is_finite( $value ) ) {
                throw new BadRequestException( 'Video frame expansion values must be finite' );
            }
        }

        $edges = array_map( fn( float $value ) : float => max( 0.0, min( 1.0, $value ) ), $edges );

        if( max( $edges ) === 0.0 ) {
            throw new BadRequestException( 'At least one video frame expansion must be greater than zero' );
        }

        return $edges;
    }


    /**
     * Raises a provider job failure with a consistent exception type.
     *
     * @param mixed $message Provider failure message
     * @return never Always throws a provider job failure exception
     */
    protected function videoFailed( mixed $message = null ) : never
    {
        throw new FailedException( is_string( $message ) && $message !== ''
            ? $message
            : 'Video generation failed' );
    }
}
