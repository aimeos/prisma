<?php

namespace Tests\Providers\Image;

use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class Api4aiTest extends TestCase
{
    use MakesPrismaRequests;


    public function testIsolate() : void
    {
        $file = $this->prisma( 'image', 'api4ai', ['api_key' => 'test'] )
            ->response( 'PNG', ['Content-Type' => 'image/png', 'X-Credits-Charged' => '1', 'X-Width' => '100', 'X-Height' => '100'] )
            ->ensure( 'isolate' )
            ->isolate( Image::fromBinary( 'PNG', 'image/png' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertEquals( 'test', $request->getHeaderLine( 'x-api-key' ) );
            $this->assertEquals( 'https://api4ai.cloud/img-bg-removal/v1/rbg/v1.0/removebg', (string) $request->getUri() );
        } );

        $this->assertEquals( 'PNG', $file->binary() );
        $this->assertEquals( 'image/png', $file->mimeType() );
        $this->assertEquals( ['used' => 1], $file->usage()->all() );
        $this->assertEquals( ['X-Credits-Charged' => '1', 'X-Width' => '100', 'X-Height' => '100'], $file->meta()->all() );
    }


    public function testRelocate() : void
    {
        $file = $this->prisma( 'image', 'api4ai', ['api_key' => 'test'] )
            ->response( 'PNG', ['Content-Type' => 'image/png'] )
            ->ensure( 'relocate' )
            ->relocate( Image::fromBinary( 'PNG', 'image/png' ), Image::fromBinary( 'PNG', 'image/png' ) );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api4ai.cloud/img-bg-removal/v1/rbg/v1.0/removebg', (string) $request->getUri() );
        } );

        $this->assertEquals( 'PNG', $file->binary() );
        $this->assertEquals( 'image/png', $file->mimeType() );
    }
}
