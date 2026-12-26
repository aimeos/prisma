<?php

namespace Tests\Providers\Text;

use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Schema\Schema;
use PHPUnit\Framework\TestCase;
use Tests\MakesPrismaRequests;


class MistralTest extends TestCase
{
    use MakesPrismaRequests;


    public function testNoApiKey() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'mistral', [] );
    }


    public function testStructured() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string(),
            'age' => Schema::integer(),
        ] );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => [
                        'content' => '{"name":"John","age":30}'
                    ]
                ]],
                'usage' => ['total_tokens' => 15, 'prompt_tokens' => 10, 'completion_tokens' => 5]
            ] )
            ->ensure( 'structure' )
            ->structure( 'Extract person info', $schema );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'https://api.mistral.ai/v1/chat/completions', (string) $request->getUri() );
            $this->assertEquals( 'mistral-large-latest', $body['model'] );
            $this->assertEquals( 'json_schema', $body['response_format']['type'] );
            $this->assertEquals( 'person', $body['response_format']['json_schema']['name'] );
            $this->assertArrayHasKey( 'schema', $body['response_format']['json_schema'] );
            $this->assertArrayHasKey( 'strict', $body['response_format']['json_schema'] );
        } );

        $this->assertEquals( ['name' => 'John', 'age' => 30], $response->structured() );
        $this->assertEquals( '{"name":"John","age":30}', $response->text() );
        $this->assertEquals( 15, $response->usage()['used'] );
    }


    public function testStructuredWithFiles() : void
    {
        $schema = Schema::for( 'description', [
            'text' => Schema::string(),
        ] );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => '{"text":"a cat"}'
                    ]
                ]],
                'usage' => ['total_tokens' => 10]
            ] )
            ->structure( 'Describe', $schema, [Image::fromBinary( 'PNG', 'image/png' )] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $content = $body['messages'][0]['content'];
            $this->assertCount( 2, $content );
            $this->assertEquals( 'image_url', $content[0]['type'] );
        } );

        $this->assertEquals( ['text' => 'a cat'], $response->structured() );
    }


    public function testStructuredWithOptions() : void
    {
        $schema = Schema::for( 'person', [
            'name' => Schema::string(),
        ] );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => '{"name":"Jane"}'
                    ]
                ]],
                'usage' => ['total_tokens' => 10]
            ] )
            ->structure( 'Extract', $schema, [], ['temperature' => 0.2, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 0.2, $body['temperature'] );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );

        $this->assertEquals( ['name' => 'Jane'], $response->structured() );
    }


    public function testStructuredWithTools() : void
    {
        $schema = Schema::for( 'person', ['name' => Schema::string()] );
        $tool = \Aimeos\Prisma\Tools::make( 'lookup', 'Looks up a person', Schema::for( 'lookup', [] ), fn() => 'found' );

        $provider = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'finish_reason' => 'tool_calls',
                    'message' => [
                        'role' => 'assistant',
                        'tool_calls' => [['id' => 'c1', 'function' => ['name' => 'lookup', 'arguments' => '{}']]],
                    ],
                ]],
            ] );
        $this->response( [
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"name":"John"}']]],
            'usage' => ['total_tokens' => 10],
        ] );

        $response = $provider->withTools( [$tool] )
            ->ensure( 'structure' )
            ->structure( 'Extract person', $schema );

        // Mistral can't combine response_format with tools, so the schema is embedded instead
        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertArrayHasKey( 'tools', $body );
            $this->assertArrayNotHasKey( 'response_format', $body );
        } );

        $this->assertEquals( ['name' => 'John'], $response->structured() );
        $this->assertCount( 1, $response->steps() );
    }


    public function testWrite() : void
    {
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => 'Hello world'
                    ]
                ]],
                'usage' => ['total_tokens' => 10, 'prompt_tokens' => 5, 'completion_tokens' => 5]
            ] )
            ->ensure( 'write' )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.mistral.ai/v1/chat/completions', (string) $request->getUri() );
            $this->assertEquals( 'POST', $request->getMethod() );
            $this->assertStringContainsString( 'Bearer test', $request->getHeaderLine( 'Authorization' ) );

            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'mistral-large-latest', $body['model'] );
            $this->assertEquals( 'Say hello', $body['messages'][0]['content'][0]['text'] );
            $this->assertCount( 1, $body['messages'] );
        } );

        $this->assertEquals( 'Hello world', $response->text() );
        $this->assertEquals( ['Hello world'], $response->texts() );
        $this->assertEquals( 10, $response->usage()['used'] );
    }


    public function testWriteError() : void
    {
        $this->expectException( PrismaException::class );

        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( ['message' => 'Bad request'], status: 400, reason: 'Bad Request' )
            ->ensure( 'write' )
            ->write( 'prompt' );
    }


    public function testWriteToolChoiceAnyMapped() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'ping', 'Returns pong', Schema::for( 'ping', [] ), fn() => 'pong' );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [['message' => ['content' => 'Done']]],
                'usage' => ['total_tokens' => 7]
            ] );

        $response->withTools( [$tool] )
            ->withToolChoice( 'any' )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            // Mistral also accepts "any" for forcing tool use
            $this->assertEquals( 'any', $body['tool_choice'] );
        } );
    }


    public function testWriteToolChoiceRequiredMapped() : void
    {
        $tool = \Aimeos\Prisma\Tools::make( 'ping', 'Returns pong', Schema::for( 'ping', [] ), fn() => 'pong' );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [['message' => ['content' => 'Done']]],
                'usage' => ['total_tokens' => 7]
            ] );

        $response->withTools( [$tool] )
            ->withToolChoice( \Aimeos\Prisma\Providers\Base::REQUIRED )
            ->ensure( 'write' )
            ->write( 'Ping the tool' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            // Mistral supports "required" for forcing tool use
            $this->assertEquals( 'required', $body['tool_choice'] );
        } );
    }


    public function testWriteWithFiles() : void
    {
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => 'An image of a cat'
                    ]
                ]]
            ] )
            ->ensure( 'write' )
            ->write( 'Describe this image', [Image::fromBinary( 'PNG', 'image/png' )] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $content = $body['messages'][0]['content'];
            $this->assertCount( 2, $content );
            $this->assertEquals( 'image_url', $content[0]['type'] );
            $this->assertEquals( 'text', $content[1]['type'] );
        } );

        $this->assertEquals( 'An image of a cat', $response->text() );
    }


    public function testWriteWithOptions() : void
    {
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => 'result'
                    ]
                ]]
            ] )
            ->ensure( 'write' )
            ->withMaxTokens( 100 )
            ->write( 'prompt', [], ['temperature' => 0.5, 'unknown' => 'ignored'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 0.5, $body['temperature'] );
            $this->assertEquals( 100, $body['max_tokens'] );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );
    }


    public function testStreamWithProviderToolsIterable() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] );

        $this->response( [
            'outputs' => [['type' => 'message.output', 'content' => 'Search result']],
            'usage' => ['total_tokens' => 10]
        ] );

        $response = $this->provider()->withTools( [\Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->ensure( 'stream' )
            ->stream( 'Search for something' );

        $chunks = [];

        foreach( $response->stream() as $chunk ) {
            $chunks[] = $chunk;
        }

        // the non-streamed Conversations path still delivers its answer through stream()
        $this->assertSame( ['Search result'], $chunks );
        $this->assertEquals( 'Search result', $response->text() );
        $this->assertEquals( 10, $response->usage()['used'] );
    }


    public function testStreamWithProviderToolsErrorOnRead() : void
    {
        // the Conversations API runs lazily like every other stream, so an HTTP/auth error surfaces on first read
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( ['error' => ['message' => 'Invalid API key']], [], 401 )
            ->ensure( 'stream' );

        $response = $this->provider()->withTools( [\Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->stream( 'Search for something' );

        $this->assertCount( 0, $this->requests() );
        $this->expectException( PrismaException::class );

        $response->text();
    }


    public function testStreamWithProviderToolsKeepsFalsyContent() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] );

        $this->response( [
            'outputs' => [['type' => 'message.output', 'content' => [['type' => 'text', 'text' => '0']]]],
            'usage' => ['total_tokens' => 1]
        ] );

        $response = $this->provider()->withTools( [\Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->ensure( 'stream' )
            ->stream( 'Answer with just zero' );

        $chunks = [];

        foreach( $response->stream() as $chunk ) {
            $chunks[] = $chunk;
        }

        // "0" is a valid answer and must not be dropped by a truthiness check
        $this->assertSame( ['0'], $chunks );
        $this->assertSame( '0', $response->text() );
    }


    public function testStreamWithProviderToolsSurfacesRateLimit() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] );

        $this->response( [
            'outputs' => [['type' => 'message.output', 'content' => 'Search result']],
            'usage' => ['total_tokens' => 10]
        ], ['x-ratelimit-remaining' => '42'] );

        $response = $this->provider()->withTools( [\Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->ensure( 'stream' )
            ->stream( 'Search for something' );

        // the rate limit of the conversation response is available once the stream is read
        $this->assertSame( 'Search result', $response->text() );
        $this->assertSame( 42, $response->rateLimit()?->remaining() );
    }


    public function testWriteWithProviderTools() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] );

        $this->response( [
            'conversation_id' => 'conv_123',
            'outputs' => [
                ['type' => 'tool.execution', 'name' => 'web_search'],
                ['type' => 'message.output', 'content' => [
                    ['type' => 'text', 'text' => 'Search '],
                    ['type' => 'tool_reference', 'tool' => 'web_search', 'url' => 'https://example.com'],
                    ['type' => 'text', 'text' => 'result'],
                ]],
            ],
            'usage' => ['total_tokens' => 10, 'prompt_tokens' => 5, 'completion_tokens' => 5]
        ] );

        $response = $this->provider()->withTools( [\Aimeos\Prisma\Tools::provider( 'web_search' )] )
            ->withSystemPrompt( 'Be brief' )
            ->write( 'Search for something', [], ['temperature' => 0.5] );

        $requests = $this->requests();
        $this->assertCount( 1, $requests );
        $this->assertStringEndsWith( '/v1/conversations', (string) $requests[0]->getUri() );

        $body = json_decode( $requests[0]->getBody()->getContents(), true );
        $this->assertEquals( [['type' => 'web_search']], $body['tools'] );
        $this->assertEquals( 'Be brief', $body['instructions'] );
        $this->assertEquals( ['temperature' => 0.5], $body['completion_args'] );
        $this->assertFalse( $body['store'] );
        $this->assertCount( 1, $body['inputs'] );
        $this->assertEquals( 'user', $body['inputs'][0]['role'] );

        $this->assertEquals( 'Search result', $response->text() );
        $this->assertEquals( 10, $response->usage()['used'] );
        $this->assertEquals( 'conv_123', $response->meta()['conversation_id'] );
    }


    public function testWriteWithReasoningEffort() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( ['choices' => [['message' => ['content' => 'ok']]], 'usage' => ['total_tokens' => 5]] )
            ->ensure( 'write' )
            ->write( 'hi', [], ['reasoning_effort' => 'high', 'unknown' => 'x'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'high', $body['reasoning_effort'] );
            $this->assertArrayNotHasKey( 'unknown', $body );
        } );
    }


    public function testStructuredWithThinking() : void
    {
        $schema = Schema::for( 'person', ['name' => Schema::string()] );

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [['finish_reason' => 'stop', 'message' => ['content' => [
                    ['type' => 'thinking', 'thinking' => [['type' => 'text', 'text' => 'Must return '], ['type' => 'text', 'text' => '{"name":"x"}']]],
                    ['type' => 'text', 'text' => '{"name":"John"}'],
                ]]]],
                'usage' => ['total_tokens' => 15]
            ] )
            ->ensure( 'structure' )
            ->structure( 'Extract person info', $schema );

        $this->assertSame( ['name' => 'John'], $response->structured() );
        $this->assertSame( '{"name":"John"}', $response->text() );
        $this->assertSame( 'Must return {"name":"x"}', $response->meta()['thinking'] );
    }


    public function testWriteWithThinkingOnly() : void
    {
        // the token limit can be reached before the answer starts, the reasoning isn't the answer
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( ['choices' => [['finish_reason' => 'length', 'message' => ['content' => [
                ['type' => 'thinking', 'thinking' => [['type' => 'text', 'text' => 'Let me think']]],
            ]]]]] )
            ->ensure( 'write' )
            ->write( 'Hello' );

        $this->assertSame( [], $response->texts() );
        $this->assertSame( 'Let me think', $response->meta()['thinking'] );
        $this->assertSame( \Aimeos\Prisma\Responses\TextResponse::LENGTH, $response->reason() );
    }


    public function testWriteSerializesOtherArrays() : void
    {
        // JSON data returned as content must not be mistaken for content blocks
        foreach( [['name' => 'John'], [['type' => 'cat', 'text' => 'Tom']], [1, 2]] as $content )
        {
            $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
                ->response( ['choices' => [['message' => ['content' => $content]]]] )
                ->ensure( 'write' )
                ->write( 'Hello' );

            $this->assertSame( json_encode( $content ), $response->text() );
        }
    }


    public function testStreamWithThinking() : void
    {
        $delta = fn( array $content ) => ['data' => ['choices' => [['delta' => ['content' => $content]]]]];
        $thinking = fn( string $text ) => ['type' => 'thinking', 'thinking' => [['type' => 'text', 'text' => $text]]];

        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->streamResponse( [
                ['data' => ['choices' => [['delta' => ['role' => 'assistant', 'content' => '']]]]],
                $delta( [$thinking( '17*3' )] ),
                $delta( [$thinking( ' = 51' ), ['type' => 'text', 'text' => '5']] ),
                ['data' => ['choices' => [['delta' => ['content' => '1']]]]],
                ['data' => ['choices' => [['delta' => ['content' => ''], 'finish_reason' => 'stop']], 'usage' => ['total_tokens' => 10]]],
                ['data' => '[DONE]'],
            ] )
            ->ensure( 'stream' )
            ->stream( 'What is 17*3?' );

        $this->assertSame( ['5', '1'], iterator_to_array( $response->stream(), false ) );
        $this->assertSame( '51', $response->text() );
        $this->assertSame( '17*3 = 51', $response->meta()['thinking'] );
    }


    public function testStreamWithThinkingAndTools() : void
    {
        $thinking = ['type' => 'thinking', 'thinking' => [['type' => 'text', 'text' => 'Use the tool']]];
        $call = ['id' => 'call_1', 'index' => 0, 'function' => ['name' => 'weather', 'arguments' => '{"city":"Rome"}']];
        $tool = \Aimeos\Prisma\Tools::make( 'weather', 'Weather of a city', Schema::for( 'weather', ['city' => Schema::string()] ), fn( $city ) => 'Sunny' );

        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] );
        $this->streamResponse( [
            ['data' => ['choices' => [['delta' => ['content' => [$thinking]]]]]],
            ['data' => ['choices' => [['delta' => ['tool_calls' => [$call]], 'finish_reason' => 'tool_calls']]]],
            ['data' => '[DONE]'],
        ] );
        $this->streamResponse( [
            ['data' => ['choices' => [['delta' => ['content' => 'Sunny in Rome'], 'finish_reason' => 'stop']]]],
            ['data' => '[DONE]'],
        ] );

        $response = $this->provider()->withTools( [$tool] )->ensure( 'stream' )->stream( 'Weather in Rome?' );

        $this->assertSame( 'Sunny in Rome', $response->text() );

        // the reasoning is sent back as content block, Mistral doesn't know "reasoning_content"
        $body = json_decode( (string) $this->requests()[1]->getBody(), true );
        $this->assertSame( [$thinking], $body['messages'][1]['content'] );
        $this->assertArrayNotHasKey( 'reasoning_content', $body['messages'][1] );
    }


    public function testWriteWithThinkingBudget() : void
    {
        $levels = [
            '' => ['low', 'medium', 'high'],
            'mistral-large-4' => ['low', 'medium', 'high'],
            'mistral-5-flash' => ['low', 'high', 'max'],
            'mistral-5-0-nano' => ['low', 'high', 'max'],
            'mistral-small-latest' => ['none', 'high', 'high'],
            'mistral-medium-3.5' => ['none', 'high', 'high'],
            'magistral-medium-latest' => ['none', 'high', 'high'],
            'mistral-large-2512' => [null, null, null],
            'ministral-8b-latest' => [null, null, null],
            'codestral-latest' => [null, null, null],
        ];

        foreach( $levels as $model => $efforts )
        {
            foreach( array_combine( [1024, 8192, 8193], $efforts ) as $budget => $effort )
            {
                $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
                    ->response( ['choices' => [['message' => ['content' => 'ok']]]] )
                    ->model( $model ?: null )
                    ->withThinkingBudget( $budget )
                    ->ensure( 'write' )
                    ->write( 'Hello' );

                $requests = $this->requests();
                $body = json_decode( (string) end( $requests )->getBody(), true );
                $this->assertSame( $effort, $body['reasoning_effort'] ?? null, $model . ' ' . $budget );
            }
        }
    }


    public function testWriteWithReasoningDisabled() : void
    {
        // models which can't disable reasoning use their default, also if a budget is set
        foreach( ['mistral-small-latest' => 'none', 'mistral-large-latest' => null, 'mistral-5-flash' => null, 'ministral-8b-latest' => null] as $model => $effort )
        {
            $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
                ->response( ['choices' => [['message' => ['content' => 'ok']]]] )
                ->model( $model )
                ->withThinkingBudget( 9000 )
                ->withReasoning( false )
                ->ensure( 'write' )
                ->write( 'Hello' );

            $requests = $this->requests();
            $body = json_decode( (string) end( $requests )->getBody(), true );
            $this->assertSame( $effort, $body['reasoning_effort'] ?? null, $model );
        }
    }


    public function testWriteReasoningEffortWinsOverBudget() : void
    {
        $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( ['choices' => [['message' => ['content' => 'ok']]]] )
            ->withThinkingBudget( 9000 )
            ->ensure( 'write' )
            ->write( 'Hello', [], ['reasoning_effort' => 'low'] );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'low', $body['reasoning_effort'] );
        } );
    }


    public function testWriteWithSystemPrompt() : void
    {
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'choices' => [[
                    'message' => [
                        'content' => 'Bonjour'
                    ]
                ]]
            ] );

        $response->withSystemPrompt( 'Always respond in French' )
            ->write( 'Say hello' );

        $this->assertPrismaRequest( function( $request, $options ) {
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertCount( 2, $body['messages'] );
            $this->assertEquals( 'system', $body['messages'][0]['role'] );
            $this->assertEquals( 'Always respond in French', $body['messages'][0]['content'] );
        } );
    }


    public function testVectorize() : void
    {
        $response = $this->prisma( 'text', 'mistral', ['api_key' => 'test'] )
            ->response( [
                'object' => 'list',
                'data' => [
                    ['object' => 'embedding', 'index' => 0, 'embedding' => [0.1, 0.2, 0.3]],
                ],
                'model' => 'mistral-embed',
                'usage' => ['prompt_tokens' => 5, 'total_tokens' => 5],
            ] )
            ->ensure( 'vectorize' )
            ->vectorize( ['Hello world'], 512 );

        $this->assertPrismaRequest( function( $request, $options ) {
            $this->assertEquals( 'https://api.mistral.ai/v1/embeddings', (string) $request->getUri() );
            $body = json_decode( $request->getBody()->getContents(), true );
            $this->assertEquals( 'mistral-embed', $body['model'] );
            $this->assertEquals( ['Hello world'], $body['input'] );
            $this->assertEquals( 512, $body['output_dimension'] );
        } );

        $this->assertEquals( [[0.1, 0.2, 0.3]], $response->vectors() );
        $this->assertEquals( 5, $response->usage()['used'] );
    }
}
