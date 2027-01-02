<?php

namespace Tests\Providers;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class BaseUrlTest extends TestCase
{
    use MakesPrismaRequests;


    #[TestWith( ['aiapinetwork', null, 'https://api.aiapi.network/v1/chat/completions'] )]
    #[TestWith( ['aiapinetwork', 'https://proxy.example.com/v1', 'https://proxy.example.com/v1/chat/completions'] )]
    #[TestWith( ['requesty', null, 'https://router.requesty.ai/v1/chat/completions'] )]
    #[TestWith( ['requesty', 'https://proxy.example.com/v1', 'https://proxy.example.com/v1/chat/completions'] )]
    #[TestWith( ['requesty', 'https://proxy.example.com/v1/', 'https://proxy.example.com/v1/chat/completions'] )]
    #[TestWith( ['groq', 'https://proxy.example.com', 'https://proxy.example.com/openai/v1/chat/completions'] )]
    #[TestWith( ['deepseek', 'https://proxy.example.com/v1', 'https://proxy.example.com/v1/chat/completions'] )]
    public function testText( string $name, ?string $url, string $expected ) : void
    {
        $this->prisma( 'text', $name, array_filter( ['api_key' => 'test', 'url' => $url] ) )
            ->response( ['choices' => [['message' => ['content' => 'Hi']]]] )
            ->write( 'Hello' );

        $this->assertPrismaRequest( function( $request ) use ( $expected ) {
            $this->assertSame( $expected, (string) $request->getUri() );
            $this->assertSame( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );
        } );
    }


    #[TestWith( ['bria', 'https://proxy.example.com/v1/status/1'] )]
    #[TestWith( ['pixeldojo', 'https://proxy.example.com/v1/jobs/1'] )]
    #[TestWith( ['pixelrouter', 'https://proxy.example.com/v1/generations/1'] )]
    public function testPathWithoutSlash( string $name, string $expected ) : void
    {
        $this->prisma( 'image', $name, ['api_key' => 'test', 'url' => 'https://proxy.example.com/v1'] )
            ->response( ['status' => $name === 'bria' ? 'IN_PROGRESS' : 'processing'] );

        $this->provider()->resume( '1' )->ready();

        $this->assertSame( $expected, (string) $this->requests()[0]->getUri() );
    }
}
