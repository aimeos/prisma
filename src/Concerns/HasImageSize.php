<?php

namespace Aimeos\Prisma\Concerns;


/**
 * Unified image sizes for image providers.
 */
trait HasImageSize
{
    // Maximum log deviation of matching aspect ratios (3%)
    private const RATIO_TOLERANCE = 0.03;


    /**
     * Replaces the unified image size by the native options of the provider.
     *
     * The "size" option is "WIDTHxHEIGHT" or a list of values in the order of preference and the first
     * one the provider supports is used. For fixed sizes or aspect ratios, it's the value with the closest
     * aspect ratio and then the closest number of pixels. Other values like "auto" are used unchanged.
     *
     * @param array<string, mixed> $options Provider options
     * @param array<int|string, string>|\Closure|null $supported Fixed sizes ("1024x1024") or aspect ratios ("1:1"), as keys of the native values if necessary,
     *  closure testing if width and height are supported or NULL for any size
     * @param \Closure|null $fn Receives the native value with its width and height and returns the provider options
     * @return array<string, mixed> Options with the native size options instead of "size"
     */
    protected function resize( array $options, array|\Closure|null $supported = null, ?\Closure $fn = null ) : array
    {
        if( !isset( $options['size'] ) ) {
            return $options;
        }

        $size = $options['size'];
        unset( $options['size'] );

        foreach( is_array( $size ) && array_is_list( $size ) ? $size : [$size] as $entry )
        {
            if( !is_string( $entry ) || !preg_match( '/^([1-9][0-9]{0,4})x([1-9][0-9]{0,4})$/D', $entry, $match ) ) {
                return $options + ['size' => $entry];
            }

            $native = match( true ) {
                is_array( $supported ) => $this->fit( (int) $match[1], (int) $match[2], $supported ),
                $supported && !$supported( (int) $match[1], (int) $match[2] ) => null,
                default => [$entry, (int) $match[1], (int) $match[2]],
            };

            if( $native !== null ) {
                return $options + ( $fn ? $fn( ...$native ) : ['size' => $native[0]] );
            }
        }

        return $options;
    }


    /**
     * Returns the reduced aspect ratio of the size.
     *
     * @param int $width Width in pixels
     * @param int $height Height in pixels
     * @return string Aspect ratio like "16:9"
     */
    protected function ratio( int $width, int $height ) : string
    {
        $gcd = $width;
        $rest = $height;

        while( $rest ) {
            [$gcd, $rest] = [$rest, $gcd % $rest];
        }

        return ( $width / $gcd ) . ':' . ( $height / $gcd );
    }


    /**
     * Returns the supported value closest to the requested size.
     *
     * Sizes of providers differ slightly from the exact aspect ratio, e.g. 1792x1024 or 1664x928 for 16:9,
     * so ratios within 3% match. Common ratios like 4:3 and 5:4 or 3:2 and 16:10 differ by 5% or more.
     *
     * @param int $width Requested width in pixels
     * @param int $height Requested height in pixels
     * @param array<int|string, string> $supported Fixed sizes ("1024x1024") or aspect ratios ("1:1"), as keys of the native values if necessary
     * @return array{0: string, 1: int, 2: int}|null Native value with its width and height or NULL if no aspect ratio matches
     */
    private function fit( int $width, int $height, array $supported ) : ?array
    {
        $result = null;
        $min = [self::RATIO_TOLERANCE, INF];

        foreach( $supported as $key => $value )
        {
            if( !preg_match( '/^([0-9]+(?:\.[0-9]+)?)([x*:])([0-9]+(?:\.[0-9]+)?)$/D', $value, $match ) || !(float) $match[1] || !(float) $match[3] ) {
                continue;
            }

            // aspect ratios have no pixels and keep the requested size
            $ratio = $match[2] === ':';
            $deviation = abs( log( $width / $height * (float) $match[3] / (float) $match[1] ) );
            $pixels = $ratio ? 0 : abs( (float) $match[1] * (float) $match[3] - $width * $height );

            if( $deviation < $min[0] || $deviation == $min[0] && $pixels < $min[1] )
            {
                $result = [is_string( $key ) ? $key : $value, $ratio ? $width : (int) $match[1], $ratio ? $height : (int) $match[3]];
                $min = [$deviation, $pixels];
            }
        }

        return $result;
    }
}
