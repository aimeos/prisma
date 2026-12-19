<?php

namespace Aimeos\Prisma\Concerns;


/**
 * Unified image sizes for image providers.
 */
trait HasImageSize
{
    // Number of pixels of sizes for aspect ratios (1 megapixel)
    private const RATIO_PIXELS = 1048576;


    /**
     * Replaces the unified image size by the native options of the provider.
     *
     * The "size" option is "WIDTHxHEIGHT", an aspect ratio like "16:9" or a list of values in the order of
     * preference and the first one the provider supports is used. Aspect ratios are sizes of around one
     * megapixel. For fixed sizes or aspect ratios, it's the value with the closest aspect ratio of the same
     * orientation or square and then the closest number of pixels. Other values like "auto" are used unchanged.
     *
     * @param array<string, mixed> $options Provider options
     * @param array<int|string, string>|\Closure|null $supported Fixed sizes ("1024x1024") or aspect ratios ("1:1"), as keys of the native values if necessary,
     *  closure testing if width and height are supported or NULL for any size
     * @param \Closure|null $fn Receives the native value with the requested width and height and returns the provider options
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
            if( !( $parsed = $this->parse( $entry ) ) ) {
                return $options + ['size' => $entry];
            }

            [$width, $height, $isRatio] = $parsed;
            [$width, $height] = $isRatio
                ? $this->dimensions( (int) $width, (int) $height )
                : [(int) $width, (int) $height];

            $native = match( true ) {
                is_array( $supported ) => $this->fit( $width, $height, $supported ),
                $supported && !$supported( $width, $height ) => null,
                default => $width . 'x' . $height,
            };

            if( $native !== null ) {
                return $options + ( $fn ? $fn( $native, $width, $height ) : ['size' => $native] );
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
        $gcd = $this->gcd( $width, $height );
        return ( $width / $gcd ) . ':' . ( $height / $gcd );
    }


    /**
     * Returns the size of the aspect ratio with around one megapixel.
     *
     * Width and height are multiples of 32, which most providers require, and keep the exact aspect ratio.
     *
     * @param int $width Width of the aspect ratio
     * @param int $height Height of the aspect ratio
     * @return array{0: int, 1: int} Width and height in pixels
     */
    private function dimensions( int $width, int $height ) : array
    {
        $gcd = $this->gcd( $width, $height );
        [$width, $height] = [intdiv( $width, $gcd ), intdiv( $height, $gcd )];

        // one of the reduced values is odd, so multiples of 32 make both multiples of 32
        $factor = max( 1, (int) round( sqrt( self::RATIO_PIXELS / ( $width * $height ) ) / 32 ) ) * 32;

        return [$width * $factor, $height * $factor];
    }


    /**
     * Returns the supported value closest to the requested size.
     *
     * It's the value with the closest aspect ratio of the same orientation or square and then the closest
     * number of pixels.
     *
     * @param int $width Requested width in pixels
     * @param int $height Requested height in pixels
     * @param array<int|string, string> $supported Fixed sizes ("1024x1024") or aspect ratios ("1:1"), as keys of the native values if necessary
     * @return string|null Native value or NULL if no orientation matches
     */
    private function fit( int $width, int $height, array $supported ) : ?string
    {
        $result = null;
        $min = [INF, INF];
        $requested = log( $width / $height );

        foreach( $supported as $key => $value )
        {
            if( !( $parsed = $this->parse( $value, true ) ) ) {
                continue;
            }

            [$nativeWidth, $nativeHeight, $isRatio] = $parsed;
            $current = log( $nativeWidth / $nativeHeight );

            if( $requested * $current < 0 ) {
                continue;
            }

            $deviation = abs( $requested - $current );
            $pixels = $isRatio ? 0 : abs( $nativeWidth * $nativeHeight - $width * $height );

            if( $deviation < $min[0] || $deviation == $min[0] && $pixels < $min[1] )
            {
                $result = is_string( $key ) ? $key : $value;
                $min = [$deviation, $pixels];
            }
        }

        return $result;
    }


    /**
     * Returns width and height of a size like "1024x1024" or an aspect ratio like "16:9".
     *
     * @param mixed $value Value to parse
     * @param bool $native TRUE to also accept native values like "1104*1472" or "19.5:9"
     * @return array{0: float, 1: float, 2: bool}|null Width, height and if it's an aspect ratio or NULL if invalid
     */
    private function parse( mixed $value, bool $native = false ) : ?array
    {
        $pattern = $native ? '/^([0-9]+(?:\.[0-9]+)?)([x*:])([0-9]+(?:\.[0-9]+)?)$/D' : '/^([1-9][0-9]{0,4})([x:])([1-9][0-9]{0,4})$/D';

        if( !is_string( $value ) || !preg_match( $pattern, $value, $match ) || !(float) $match[1] || !(float) $match[3] ) {
            return null;
        }

        return [(float) $match[1], (float) $match[3], $match[2] === ':'];
    }


    /**
     * Returns the greatest common divisor.
     *
     * @param int $a First number
     * @param int $b Second number
     * @return int Greatest common divisor
     */
    private function gcd( int $a, int $b ) : int
    {
        while( $b ) {
            [$a, $b] = [$b, $a % $b];
        }

        return $a;
    }
}
