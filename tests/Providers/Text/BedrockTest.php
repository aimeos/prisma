<?php

namespace Tests\Providers\Text;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Exceptions\RateLimitException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Schema\Schema;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class BedrockTest extends TestCase
{
    use MakesPrismaRequests;


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'bedrock', [] );
    }


    public function testStream() : void
    {
        $deltas = [];

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( $this->events( [
                'messageStart' => ['role' => 'assistant'],
                'contentBlockDelta' => ['contentBlockIndex' => 0, 'delta' => ['text' => 'Hello']],
                ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['text' => ' world']]],
                'contentBlockStop' => ['contentBlockIndex' => 0],
                'messageStop' => ['stopReason' => 'end_turn'],
                'metadata' => ['usage' => ['inputTokens' => 5, 'outputTokens' => 7, 'totalTokens' => 12], 'metrics' => ['latencyMs' => 100]],
            ] ), ['Content-Type' => 'application/vnd.amazon.eventstream'] )
            ->ensure( 'stream' )
            ->stream( 'Say hello' );

        foreach( $response->stream() as $chunk ) {
            $deltas[] = $chunk;
        }

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://bedrock-runtime.us-east-1.amazonaws.com/model/global.amazon.nova-2-lite-v1:0/converse-stream', (string) $request->getUri() );
        } );

        $this->assertSame( ['Hello', ' world'], $deltas );
        $this->assertEquals( 'Hello world', $response->text() );
        $this->assertEquals( 'stop', $response->reason() );
        $this->assertEquals( 12, $response->usage()['used'] );
    }


    public function testStreamCorrupt() : void
    {
        $frame = $this->events( ['messageStart' => ['role' => 'assistant']] );
        $frame[strlen( $frame ) - 6] = 'X'; // payload byte, so the message CRC mismatches

        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'Invalid event stream message' );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( $frame )
            ->stream( 'hi' );

        foreach( $response->stream() as $chunk ) {}
    }


    public function testStreamException() : void
    {
        $this->expectException( RateLimitException::class );
        $this->expectExceptionMessage( 'Too many requests' );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( $this->events( ['throttlingException' => ['message' => 'Too many requests']], 'exception' ) )
            ->stream( 'hi' );

        foreach( $response->stream() as $chunk ) {}
    }


    public function testStreamTruncated() : void
    {
        $this->expectException( PrismaException::class );
        $this->expectExceptionMessage( 'Incomplete event stream message' );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( substr( $this->events( ['messageStart' => ['role' => 'assistant']] ), 0, -3 ) )
            ->stream( 'hi' );

        foreach( $response->stream() as $chunk ) {}
    }


    public function testStreamWithTools() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'echo', 'Echoes the text', Schema::for( 'echo', ['text' => Schema::string()] ), fn() => 'pong' );

        // turn 1 streams reasoning and a tool call with split JSON input, turn 2 the final text
        $provider = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( $this->events( [
                ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['reasoningContent' => ['text' => 'Think']]]],
                ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['reasoningContent' => ['signature' => 'sig']]]],
                ['contentBlockStop', ['contentBlockIndex' => 0]],
                ['contentBlockStart', ['contentBlockIndex' => 1, 'start' => ['toolUse' => ['toolUseId' => 't1', 'name' => 'echo']]]],
                ['contentBlockDelta', ['contentBlockIndex' => 1, 'delta' => ['toolUse' => ['input' => '{"text":']]]],
                ['contentBlockDelta', ['contentBlockIndex' => 1, 'delta' => ['toolUse' => ['input' => '"pong"}']]]],
                ['contentBlockStop', ['contentBlockIndex' => 1]],
                ['messageStop', ['stopReason' => 'tool_use']],
            ] ) );
        $this->response( $this->events( [
            ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['text' => 'Done']]],
            ['contentBlockStop', ['contentBlockIndex' => 0]],
            ['messageStop', ['stopReason' => 'end_turn']],
        ] ) );

        $chunks = [];
        $response = $provider->withTools( [$tool] )
            ->ensure( 'stream' )
            ->stream( 'echo pong' );

        foreach( $response->stream() as $chunk ) {
            $chunks[] = $chunk instanceof \Aimeos\Prisma\Tools\Step
                ? ['name' => $chunk->name(), 'done' => $chunk->done(), 'result' => $chunk->result()]
                : $chunk;
        }

        $this->assertSame( ['name' => 'echo', 'done' => false, 'result' => ''], $chunks[0] );
        $this->assertSame( ['name' => 'echo', 'done' => true, 'result' => 'pong'], $chunks[1] );
        $this->assertSame( 'Done', $chunks[2] );
        $this->assertEquals( 'Done', $response->text() );

        // the replayed assistant turn carries the reasoning and the decoded tool input
        $body = json_decode( $this->requests()[1]->getBody()->getContents(), true );
        $content = $body['messages'][1]['content'];
        $this->assertEquals( ['text' => 'Think', 'signature' => 'sig'], $content[0]['reasoningContent']['reasoningText'] );
        $this->assertEquals( ['toolUseId' => 't1', 'name' => 'echo', 'input' => ['text' => 'pong']], $content[1]['toolUse'] );
    }


    public function testStreamWithToolsRedacted() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'echo', 'Echoes the text', Schema::for( 'echo', ['text' => Schema::string()] ), fn() => 'pong' );

        // redacted reasoning at index 0 has no start event, the tool use at index 1 has one
        $provider = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( $this->events( [
                ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['reasoningContent' => ['redactedContent' => 'ZW5j']]]],
                ['contentBlockStop', ['contentBlockIndex' => 0]],
                ['contentBlockStart', ['contentBlockIndex' => 1, 'start' => ['toolUse' => ['toolUseId' => 't1', 'name' => 'echo']]]],
                ['contentBlockDelta', ['contentBlockIndex' => 1, 'delta' => ['toolUse' => ['input' => '{"text":"pong"}']]]],
                ['contentBlockStop', ['contentBlockIndex' => 1]],
                ['messageStop', ['stopReason' => 'tool_use']],
            ] ) );
        $this->response( $this->events( [
            ['contentBlockDelta', ['contentBlockIndex' => 0, 'delta' => ['text' => 'Done']]],
            ['messageStop', ['stopReason' => 'end_turn']],
        ] ) );

        $response = $provider->withTools( [$tool] )->stream( 'echo pong' );

        $this->assertEquals( 'Done', $response->text() );
        $this->assertEquals( ['text' => 'pong'], $response->steps()[0]->arguments() );

        $body = json_decode( $this->requests()[1]->getBody()->getContents(), true );
        $content = $body['messages'][1]['content'];
        $this->assertEquals( ['redactedContent' => 'ZW5j'], $content[0]['reasoningContent'] );
        $this->assertEquals( ['toolUseId' => 't1', 'name' => 'echo', 'input' => ['text' => 'pong']], $content[1]['toolUse'] );
    }


    public function testStructured() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string(),
            'age' => Schema::integer(),
        ] );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => '{"name":"John","age":30}'
                        ]]
                    ]
                ],
                'stopReason' => 'end_turn',
                'usage' => ['inputTokens' => 10, 'outputTokens' => 5]
            ] )
            ->ensure( 'structure' )
            ->structure( 'Extract person info', $schema );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertStringContainsString( '/model/global.amazon.nova-2-lite-v1:0/converse', (string) $request->getUri() );
            $prompt = $body['messages'][0]['content'][0]['text'];
            $this->assertStringContainsString( 'Extract person info', $prompt );
            $this->assertStringContainsString( 'JSON', $prompt );
        } );

        $this->assertEquals( ['name' => 'John', 'age' => 30], $response->structured() );
        $this->assertEquals( 15, $response->usage()['used'] );
    }


    public function testStructuredStripsCodeBlocks() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string(),
        ] );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => "```json\n{\"name\":\"John\"}\n```"
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 3]
            ] )
            ->structure( 'Extract', $schema );

        $this->assertEquals( ['name' => 'John'], $response->structured() );
    }


    public function testStructuredWithFiles() : void
    {
        $schema = Schema::for( 'description', [
            'text' => Schema::string(),
        ] );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => '{"text":"a cat"}'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 10, 'outputTokens' => 5]
            ] )
            ->structure( 'Describe', $schema, [Image::fromBinary( 'PNG', 'image/png' )] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $content = $body['messages'][0]['content'];
            $this->assertCount( 2, $content );
            $this->assertArrayHasKey( 'image', $content[0] );
        } );

        $this->assertEquals( ['text' => 'a cat'], $response->structured() );
    }


    public function testStructuredWithOptions() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string(),
        ] );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => '{"name":"Jane"}'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 3]
            ] )
            ->structure( 'Extract', $schema, [], ['temperature' => 0.2, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 0.2, $body['inferenceConfig']['temperature'] );
            $this->assertArrayNotHasKey( 'unknown', $body['inferenceConfig'] );
        } );

        $this->assertEquals( ['name' => 'Jane'], $response->structured() );
    }


    public function testWrite() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => 'Hello world'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 3]
            ] )
            ->ensure( 'write' )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://bedrock-runtime.us-east-1.amazonaws.com/model/global.amazon.nova-2-lite-v1:0/converse', (string) $request->getUri() );
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertStringContainsString( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'Say hello', $body['messages'][0]['content'][0]['text'] );
            $this->assertCount( 1, $body['messages'] );
            $this->assertArrayNotHasKey( 'system', $body );
        } );

        $this->assertEquals( 'Hello world', $response->text() );
        $this->assertEquals( ['Hello world'], $response->texts() );
        $this->assertEquals( 8, $response->usage()['used'] );
    }


    public function testWriteError() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( ['message' => 'Bad request'], status: 400, reason: 'Bad Request' )
            ->ensure( 'write' )
            ->write( 'prompt' );
    }


    public function testWriteToolChoiceAutoOmitted() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'ping', 'Returns pong', Schema::for( 'ping', [] ), fn() => 'pong' );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => ['message' => ['role' => 'assistant', 'content' => [['text' => 'Done']]]],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 2]
            ] );

        $response->withTools( [$tool] )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            // auto is the default, so no toolChoice is sent
            $this->assertArrayHasKey( 'tools', $body['toolConfig'] );
            $this->assertArrayNotHasKey( 'toolChoice', $body['toolConfig'] );
        } );
    }


    public function testWriteToolChoiceRequiredMapped() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'ping', 'Returns pong', Schema::for( 'ping', [] ), fn() => 'pong' );

        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => ['message' => ['role' => 'assistant', 'content' => [['text' => 'Done']]]],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 2]
            ] );

        $response->withTools( [$tool] )
            ->withToolChoice( \Aimeos\Prisma\Providers\Base::REQUIRED )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $raw = $request->getBody()->getContents();
            // forced tool use maps to Converse "any" as an object, not an array
            $this->assertStringContainsString( '"any":{}', $raw );
            $this->assertSame( [], json_decode( $raw, true )['toolConfig']['toolChoice']['any'] );
        } );
    }


    public function testWriteToolLoopEmptyInputIsObject() : void
    {
        $tool = \Aimeos\Prisma\Tools::make(
            'ping',
            'Returns pong',
            Schema::for( 'ping', [] ),
            fn() => 'pong'
        );

        $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] );

        // First response: model calls the tool without arguments ("input": {})
        $this->response( [
            'output' => [
                'message' => [
                    'role' => 'assistant',
                    'content' => [[
                        'toolUse' => ['toolUseId' => 'tool_1', 'name' => 'ping', 'input' => (object) []]
                    ]]
                ]
            ],
            'usage' => ['inputTokens' => 5, 'outputTokens' => 3]
        ] );

        // Second response: model finishes after receiving the tool result
        $response = $this->response( [
            'output' => [
                'message' => [
                    'role' => 'assistant',
                    'content' => [['text' => 'Done']]
                ]
            ],
            'usage' => ['inputTokens' => 5, 'outputTokens' => 2]
        ] );

        $response->withTools( [$tool] )
            ->withMaxSteps( 5 )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $requests = $this->requests();
        $this->assertCount( 2, $requests );

        // The resent assistant turn must carry an object input, not a JSON array
        $body = $requests[1]->getBody()->getContents();
        $this->assertStringContainsString( '"input":{}', $body );

        $decoded = json_decode( $body, true );
        $this->assertSame( [], $decoded['messages'][1]['content'][0]['toolUse']['input'] );
    }




    public function testWriteWithFiles() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => 'An image of a cat'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 10, 'outputTokens' => 5]
            ] )
            ->ensure( 'write' )
            ->write( 'Describe this image', [Image::fromBinary( 'PNG', 'image/png' )] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $content = $body['messages'][0]['content'];
            $this->assertCount( 2, $content );
            $this->assertArrayHasKey( 'image', $content[0] );
            $this->assertArrayHasKey( 'text', $content[1] );
        } );

        $this->assertEquals( 'An image of a cat', $response->text() );
    }


    public function testWriteWithMessages() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [ 'message' => [ 'role' => 'assistant', 'content' => [[ 'text' => 'Blue' ]] ] ],
            ] )
            ->withMessages( [
                ['role' => 'user', 'content' => 'Recommend a colour'],
                ['role' => 'assistant', 'content' => 'How about blue?'],
            ] )
            ->write( 'Sounds good, why?' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );

            $this->assertCount( 3, $body['messages'] );

            $this->assertEquals( 'user', $body['messages'][0]['role'] );
            $this->assertEquals( 'Recommend a colour', $body['messages'][0]['content'][0]['text'] );

            $this->assertEquals( 'assistant', $body['messages'][1]['role'] );
            $this->assertEquals( 'How about blue?', $body['messages'][1]['content'][0]['text'] );

            $this->assertEquals( 'Sounds good, why?', $body['messages'][2]['content'][0]['text'] );
        } );

        $this->assertEquals( 'Blue', $response->text() );
    }


    public function testWriteWithOptions() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => 'result'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 2]
            ] )
            ->ensure( 'write' )
            ->withMaxTokens( 100 )
            ->write( 'prompt', [], ['temperature' => 0.5, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 0.5, $body['inferenceConfig']['temperature'] );
            $this->assertEquals( 100, $body['inferenceConfig']['maxTokens'] );
            $this->assertArrayNotHasKey( 'unknown', $body['inferenceConfig'] );
        } );
    }


    public function testWriteWithSystemPrompt() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'output' => [
                    'message' => [
                        'role' => 'assistant',
                        'content' => [[
                            'text' => 'Bonjour'
                        ]]
                    ]
                ],
                'usage' => ['inputTokens' => 5, 'outputTokens' => 2]
            ] );

        $response->withSystemPrompt( 'Always respond in French' )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'Always respond in French', $body['system'][0]['text'] );
        } );
    }


    public function testVectorize() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'embeddings' => [[
                    'embeddingType' => 'TEXT',
                    'embedding' => [0.1, 0.2, 0.3],
                ]],
            ] )
            ->ensure( 'vectorize' )
            ->vectorize( ['Hello world'], 384 );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals(
                'https://bedrock-runtime.us-east-1.amazonaws.com/model/amazon.nova-2-multimodal-embeddings-v1:0/invoke',
                (string) $request->getUri()
            );
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'nova-multimodal-embed-v1', $body['schemaVersion'] );
            $this->assertEquals( 'SINGLE_EMBEDDING', $body['taskType'] );
            $this->assertEquals( 'GENERIC_INDEX', $body['singleEmbeddingParams']['embeddingPurpose'] );
            $this->assertEquals( 384, $body['singleEmbeddingParams']['embeddingDimension'] );
            $this->assertEquals( 'END', $body['singleEmbeddingParams']['text']['truncationMode'] );
            $this->assertEquals( 'Hello world', $body['singleEmbeddingParams']['text']['value'] );
        } );

        $this->assertEquals( [[0.1, 0.2, 0.3]], $response->vectors() );
    }


    public function testVectorizeChunks() : void
    {
        $prisma = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] );

        for( $i = 0; $i < 17; $i++ ) {
            $prisma->response( ['embedding' => [(float) $i], 'inputTextTokenCount' => 1] );
        }

        $response = $prisma->provider()->model( 'amazon.titan-embed-text-v2:0' )
            ->vectorize( array_map( fn( $i ) => 'Text ' . $i, range( 0, 16 ) ) );

        $this->assertCount( 17, $this->requests() );
        $this->assertEquals( array_map( fn( $i ) => [(float) $i], range( 0, 16 ) ), $response->vectors() );
        $this->assertEquals( 17, $response->usage()['used'] );
    }


    public function testVectorizeMissing() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( ['embeddings' => []] )
            ->ensure( 'vectorize' )
            ->vectorize( ['Hello world'] );

        $this->assertSame( [null], $response->vectors() );
    }


    public function testVectorizeMissingTitan() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( ['embedding' => null] )
            ->ensure( 'vectorize' )
            ->model( 'amazon.titan-embed-text-v2:0' )
            ->vectorize( ['Hello world'] );

        $this->assertSame( [null], $response->vectors() );
    }


    public function testVectorizeTitan() : void
    {
        $response = $this->prisma( 'text', 'bedrock', ['api_key' => 'test'] )
            ->response( [
                'embedding' => [0.1, 0.2, 0.3],
                'inputTextTokenCount' => 4,
            ] )
            ->ensure( 'vectorize' )
            ->model( 'amazon.titan-embed-text-v2:0' )
            ->vectorize( ['Hello world'], 512 );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'Hello world', $body['inputText'] );
            $this->assertEquals( 512, $body['dimensions'] );
        } );

        $this->assertEquals( [[0.1, 0.2, 0.3]], $response->vectors() );
        $this->assertEquals( 4, $response->usage()['used'] );
    }


    /**
     * Encodes AWS event stream messages.
     *
     * @param array<int|string, mixed> $events Payloads keyed by event type or [type, payload] pairs
     * @param string $messageType Message type header
     * @return string Binary event stream
     */
    private function events( array $events, string $messageType = 'event' ) : string
    {
        $stream = '';

        foreach( $events as $type => $payload )
        {
            if( is_int( $type ) ) {
                [$type, $payload] = $payload;
            }

            $typeHeader = $messageType === 'event' ? ':event-type' : ':exception-type';
            $headers = '';

            foreach( [':message-type' => $messageType, $typeHeader => $type, ':content-type' => 'application/json'] as $name => $value ) {
                $headers .= chr( strlen( $name ) ) . $name . chr( 7 ) . pack( 'n', strlen( $value ) ) . $value;
            }

            $body = json_encode( $payload );
            $prelude = pack( 'NN', 16 + strlen( $headers ) + strlen( $body ), strlen( $headers ) );
            $message = $prelude . pack( 'N', crc32( $prelude ) ) . $headers . $body;
            $stream .= $message . pack( 'N', crc32( $message ) );
        }

        return $stream;
    }
}
