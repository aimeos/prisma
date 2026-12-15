<?php

namespace Tests\Concerns;

use Aimeos\Prisma\Concerns\HasImageSize;
use PHPUnit\Framework\TestCase;


class HasImageSizeTest extends TestCase
{
    public function testResizeNoSize() : void
    {
        $this->assertSame( ['n' => 1], $this->object()->size( ['n' => 1] ) );
    }


    public function testResizeAny() : void
    {
        $this->assertSame( ['size' => '1536x1024'], $this->object()->size( ['size' => '1536x1024'] ) );
        $this->assertSame( ['size' => '2048x1152'], $this->object()->size( ['size' => ['2048x1152', '1024x1024']] ) );
    }


    public function testResizeSizes() : void
    {
        $sizes = ['1024x1024', '1792x1024', '1024x1792'];

        $this->assertSame( ['size' => '1792x1024'], $this->object()->size( ['size' => ['1536x1024', '1920x1080']], $sizes ) );
        $this->assertSame( [], $this->object()->size( ['size' => ['1536x1024', '1024x768']], $sizes ) );
    }


    public function testResizeClosestPixels() : void
    {
        $sizes = ['1024x1024', '2048x2048', '512x512'];

        $this->assertSame( ['size' => '512x512'], $this->object()->size( ['size' => '600x600'], $sizes ) );
        $this->assertSame( ['size' => '2048x2048'], $this->object()->size( ['size' => '1800x1800'], $sizes ) );
    }


    public function testResizeRatios() : void
    {
        $ratios = ['1:1', '16x9', '19.5:9'];

        $this->assertSame( ['size' => '16x9'], $this->object()->size( ['size' => '1920x1080'], $ratios ) );
        $this->assertSame( ['size' => '19.5:9'], $this->object()->size( ['size' => '2340x1080'], $ratios ) );
    }


    public function testResizeNativeKeys() : void
    {
        $sizes = ['SQUARE_HD' => '1:1', 'LANDSCAPE_16_9' => '16:9'];

        $this->assertSame( ['size' => 'LANDSCAPE_16_9'], $this->object()->size( ['size' => '1792x1024'], $sizes ) );
    }


    public function testResizeCallback() : void
    {
        $result = $this->object()->size( ['size' => '1920x1080'], ['1:1', '16:9'], fn( $ratio, $width, $height ) => [
            'aspect_ratio' => $ratio, 'width' => $width, 'height' => $height
        ] );

        $this->assertSame( ['aspect_ratio' => '16:9', 'width' => 1920, 'height' => 1080], $result );
    }


    public function testResizeCallbackSize() : void
    {
        $result = $this->object()->size( ['size' => '1920x1080'], ['1024x1024', '1792x1024'], fn( $size, $width, $height ) => [
            'width' => $width, 'height' => $height
        ] );

        $this->assertSame( ['width' => 1792, 'height' => 1024], $result );
    }


    public function testResizeValidator() : void
    {
        $valid = fn( $width, $height ) => max( $width, $height ) <= 1440;

        $this->assertSame( ['size' => '1440x800'], $this->object()->size( ['size' => ['2048x1152', '1440x800']], $valid ) );
        $this->assertSame( [], $this->object()->size( ['size' => '2048x1152'], $valid ) );
    }


    public function testResizeExplicitOptions() : void
    {
        $result = $this->object()->size( ['size' => '1920x1080', 'aspect_ratio' => '1:1'], ['1:1', '16:9'], fn( $ratio ) => [
            'aspect_ratio' => $ratio
        ] );

        $this->assertSame( ['aspect_ratio' => '1:1'], $result );
    }


    public function testResizeNative() : void
    {
        $sizes = ['1024x1024', 'auto'];

        $this->assertSame( ['size' => 'auto'], $this->object()->size( ['size' => 'auto'], $sizes ) );
        $this->assertSame( ['size' => '1104*1472'], $this->object()->size( ['size' => '1104*1472'], $sizes ) );
        $this->assertSame( ['size' => ['width' => 1, 'height' => 1]], $this->object()->size( ['size' => ['width' => 1, 'height' => 1]] ) );
        $this->assertSame( ['size' => 'auto'], $this->object()->size( ['size' => ['1536x1024', 'auto']], $sizes ) );
    }


    public function testRatio() : void
    {
        $this->assertSame( '16:9', $this->object()->reduce( 1920, 1080 ) );
        $this->assertSame( '7:4', $this->object()->reduce( 1792, 1024 ) );
        $this->assertSame( '1:1', $this->object()->reduce( 512, 512 ) );
    }


    private function object() : object
    {
        return new class {
            use HasImageSize;

            /**
             * @param array<string, mixed> $options
             * @param array<int|string, string>|\Closure|null $supported
             * @return array<string, mixed>
             */
            public function size( array $options, array|\Closure|null $supported = null, ?\Closure $fn = null ) : array
            {
                return $this->resize( $options, $supported, $fn );
            }


            public function reduce( int $width, int $height ) : string
            {
                return $this->ratio( $width, $height );
            }
        };
    }
}
