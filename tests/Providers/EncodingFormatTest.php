<?php

namespace Tests\Providers;

use Aimeos\Prisma\Files\Image;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class EncodingFormatTest extends TestCase
{
    use MakesPrismaRequests;


    // base64 encoded vectors can't be read by VectorResponse
    #[TestWith( ['text', 'aiapinetwork'] )]
    #[TestWith( ['text', 'alibaba'] )]
    #[TestWith( ['text', 'azure'] )]
    #[TestWith( ['text', 'fal'] )]
    #[TestWith( ['text', 'openai'] )]
    #[TestWith( ['text', 'requesty'] )]
    #[TestWith( ['image', 'openrouter'] )]
    public function testIgnored( string $type, string $name ) : void
    {
        $input = $type === 'image' ? Image::fromUrl( 'https://example.com/cat.png', 'image/png' ) : 'Hello';

        $response = $this->prisma( $type, $name, ['api_key' => 'test', 'url' => 'https://proxy.example.com/'] )
            ->response( ['data' => [['embedding' => [0.1, 0.2]]]] )
            ->vectorize( [$input], null, ['encoding_format' => 'base64'] );

        $this->assertSame( [0.1, 0.2], $response->first() );

        $this->assertPrismaRequest( function( $request ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertArrayHasKey( 'input', $body );
            $this->assertArrayNotHasKey( 'encoding_format', $body );
        } );
    }
}
