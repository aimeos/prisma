<?php

namespace Aimeos\Prisma\Concerns;

use Aimeos\Prisma\Values\Mode;


/**
 * OpenAI-compatible API methods for chat completions and responses.
 *
 * Requires a Base provider using CallsTools.
 */
trait OpenaiApi
{
    /**
     * Runs the chat completions tool loop for OpenAI-compatible APIs.
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @return \Aimeos\Prisma\Responses\TextResponse Text response
     */
    protected function completions( string $endpoint, string $defaultModel, array $messages, array $options ) : \Aimeos\Prisma\Responses\TextResponse
    {
        return \Aimeos\Prisma\Responses\TextResponse::fromStream(
            fn( \Aimeos\Prisma\Responses\TextResponse $res ) => $this->runCompletions( $res, $endpoint, $defaultModel, $messages, $options )
        )->resolve();
    }


    /**
     * Sends the first chat completions request without waiting for the answer.
     *
     * The answer is received when the returned response is used, so several requests sent
     * before using their responses are processed by the API at the same time.
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @return \Aimeos\Prisma\Responses\TextResponse Lazy text response
     */
    protected function deferCompletions( string $endpoint, string $defaultModel, array $messages, array $options ) : \Aimeos\Prisma\Responses\TextResponse
    {
        $params = $this->completionParams( $defaultModel, $messages, $options, 1, false );
        $promise = $this->client()->postAsync( $endpoint, ['json' => $params] );

        return \Aimeos\Prisma\Responses\TextResponse::fromStream(
            fn( \Aimeos\Prisma\Responses\TextResponse $res ) => $this->runCompletions( $res, $endpoint, $defaultModel, $messages, $options, false, $promise )
        );
    }


    /**
     * Streams the chat completions tool loop as a lazy TextResponse for OpenAI-compatible APIs.
     *
     * Lazy dual of completions(): iterate the returned response for live deltas and tool steps,
     * or call any accessor to drain and assemble the final response.
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @return \Aimeos\Prisma\Responses\TextResponse Lazy streaming text response
     */
    protected function streamCompletions( string $endpoint, string $defaultModel, array $messages, array $options ) : \Aimeos\Prisma\Responses\TextResponse
    {
        return \Aimeos\Prisma\Responses\TextResponse::fromStream(
            fn( \Aimeos\Prisma\Responses\TextResponse $res ) => $this->runCompletions( $res, $endpoint, $defaultModel, $messages, $options, true )
        );
    }


    /**
     * Builds the request payload for one chat completions turn.
     *
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Provider specific options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $stream Whether to enable SSE streaming
     * @return array<string, mixed> Request payload
     */
    protected function completionParams( string $defaultModel, array $messages, array $options, int $step, bool $stream ) : array
    {
        $params = [
            'model' => $this->modelName( $defaultModel ),
            'messages' => $messages,
        ] + ( $stream ? ['stream' => true, 'stream_options' => ['include_usage' => true]] : [] ) + $options;

        if( $this->maxTokens() ) {
            $params[$this->maxTokensParam()] = $this->maxTokens();
        }

        if( $effort = $this->effort() ) {
            $params += ['reasoning_effort' => $effort];
        }

        $params += $this->reasoningParams();

        return $this->applyTools( $params, $step );
    }


    /**
     * Adds the tools and step-aware tool choice to a request payload.
     *
     * The configured tool choice is applied only on the first step so the model can produce a
     * final text answer after calling the tools.
     *
     * @param array<string, mixed> $params Request payload
     * @param int $step Current step in the tool loop (1-based)
     * @return array<string, mixed> Request payload with tools applied
     */
    private function applyTools( array $params, int $step ) : array
    {
        if( $tools = $this->toolsParam( $params ) )
        {
            $params['tools'] = $tools;
            $choice = $step === 1 ? $this->toolChoiceParam() : 'auto';

            if( $choice !== null ) {
                $params['tool_choice'] = $choice;
            }
        }

        return $params;
    }


    /**
     * Maps the reasoning settings to the effort level, disabled reasoning wins over the thinking budget.
     *
     * @return string|null Reasoning effort or null to use the model default
     */
    private function effort() : ?string
    {
        $budget = $this->thinkingBudget();

        $level = match( true ) {
            $this->reasoningEnabled() === false => 0,
            !$budget => null,
            $budget <= 1024 => 1,
            $budget <= 8192 => 2,
            default => 3,
        };

        return $level !== null ? $this->effortLevels()[$level] ?? null : null;
    }


    /**
     * Returns the effort levels for disabled reasoning and for small, medium and large thinking budgets.
     *
     * @return array<int, string|null> Four effort levels, null or missing if not supported
     */
    protected function effortLevels() : array
    {
        return [null, 'low', 'medium', 'high'];
    }


    /**
     * Returns the name of the chat completions parameter for the maximum number of output tokens.
     *
     * @return string Parameter name
     */
    protected function maxTokensParam() : string
    {
        return 'max_tokens';
    }


    /**
     * Runs the chat completions tool loop, streaming if requested.
     *
     * Single loop shared by write() (drained via completions()) and stream() (iterated lazily).
     *
     * @param \Aimeos\Prisma\Responses\TextResponse $res Response to populate when the loop ends
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Provider specific options
     * @param bool $stream Whether to stream the turns
     * @param \GuzzleHttp\Promise\PromiseInterface|null $sent Already sent request of the first turn
     * @return \Generator<int, mixed> Text deltas and tool steps
     */
    protected function runCompletions( \Aimeos\Prisma\Responses\TextResponse $res, string $endpoint, string $defaultModel, array $messages, array $options, bool $stream = false, ?\GuzzleHttp\Promise\PromiseInterface $sent = null ) : \Generator
    {
        $read = $stream ? $this->readCompletion( ... ) : null;

        $turn = function( int $step, array $messages, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit ) use ( $endpoint, $defaultModel, $options, $stream, $read, &$sent ) {
            if( $sent )
            {
                [$promise, $sent] = [$sent, null]; // only the first turn was sent already
                return $this->received( $promise->wait(), $rateLimit );
            }

            return yield from $this->turn( $endpoint, $this->completionParams( $defaultModel, $messages, $options, $step, $stream ), $read, $rateLimit );
        };

        $this->applyCompletion( $res, yield from $this->toolLoop( $res, $messages, $turn,
            fn( array $result ) => [$this->completionTexts( $result ), $this->toolCalls( $result )],
            fn( array $messages, array $result, array $steps ) => array_merge( $messages, [
                $result['choices'][0]['message'] ?? ['role' => 'assistant', 'content' => null]
            ], $this->toolResults( $steps ) )
        ) );
    }


    /**
     * Builds content blocks with image URLs and a text prompt.
     *
     * @param string $prompt Text prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Image files
     * @return array<int, array<string, mixed>> Content blocks
     */
    protected function content( string $prompt, array $files ) : array
    {
        $content = [];

        foreach( $files as $file )
        {
            $content[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => $file->uri()
                ]
            ];
        }

        $content[] = ['type' => 'text', 'text' => $prompt];

        return $content;
    }


    /**
     * Creates embedding vectors for the OpenAI-compatible embeddings endpoint.
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default embedding model name
     * @param array<int, mixed> $inputs Inputs to embed
     * @param int|null $size Requested vector size or null for the provider default
     * @param array<string, mixed> $options Pre-filtered request options
     * @param string $sizeParam Request field carrying the vector size (e.g. "dimensions")
     * @return \Aimeos\Prisma\Responses\VectorResponse Embedding vector response
     */
    protected function embeddings( string $endpoint, string $defaultModel, array $inputs, ?int $size, array $options, string $sizeParam = 'dimensions' ) : \Aimeos\Prisma\Responses\VectorResponse
    {
        $request = [
            'model' => $this->modelName( $defaultModel ),
            'input' => array_values( $inputs ),
        ] + ( $size ? [$sizeParam => $size] : [] ) + $options;

        $data = $this->post( $endpoint, $request );

        /** @var array<int, array<string, mixed>> $items */
        $items = $data['data'] ?? [];
        /** @var array<int, array<int, float>|null> $vectors */
        $vectors = array_map( fn( $item ) => $item['embedding'] ?? null, $items );

        /** @var array<string, mixed> $usage */
        $usage = $data['usage'] ?? [];
        $used = $usage['total_tokens'] ?? 0;

        $meta = $data;
        unset( $meta['data'], $meta['usage'] );

        return \Aimeos\Prisma\Responses\VectorResponse::fromVectors( $vectors )
            ->withUsage( is_numeric( $used ) ? (float) $used : 0, $usage )
            ->withMeta( $meta );
    }


    /**
     * Returns the JSON Schema with "additionalProperties" disabled on every object.
     *
     * The OpenAI-compatible chat completions and responses endpoints require
     * "additionalProperties": false on each object for strict schema adherence.
     *
     * @param array<string, mixed> $schema JSON Schema definition
     * @return array<string, mixed> JSON Schema definition with closed objects
     */
    protected function jsonSchema( array $schema ) : array
    {
        return \Aimeos\Prisma\Schema\Schema::map( $schema, function( array $node ) {
            $type = $node['type'] ?? null;

            if( $type === 'object' || ( is_array( $type ) && in_array( 'object', $type, true ) ) ) {
                $node['additionalProperties'] = false;
            }

            return $node;
        } );
    }


    /**
     * Builds chat messages array with optional system prompt, history and user content.
     *
     * @param array<int, array<string, mixed>> $content User message content blocks
     * @return array<int, array<string, mixed>> Messages array
     */
    protected function messages( array $content ) : array
    {
        $messages = [];

        if( $system = $this->systemPrompt() ) {
            $messages[] = ['role' => 'system', 'content' => $system];
        }

        foreach( $this->history() as $msg )
        {
            $messages[] = $msg['role'] === 'assistant'
                ? ['role' => 'assistant', 'content' => $msg['content']]
                : ['role' => 'user', 'content' => $this->content( $msg['content'], $msg['files'] )];
        }

        $messages[] = ['role' => 'user', 'content' => $content];

        return $messages;
    }


    /**
     * Parses tool calls from the API response.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, array{id: string|null, name: string, arguments: array<string, mixed>}> Parsed tool calls
     */
    protected function toolCalls( array $result ) : array
    {
        $toolCalls = [];

        /** @var array<int, array<string, mixed>> $choices */
        $choices = $result['choices'] ?? [];

        foreach( $choices as $choice )
        {
            /** @var array<int, array<string, mixed>> $calls */
            $calls = $choice['message']['tool_calls'] ?? [];

            foreach( $calls as $call )
            {
                /** @var array{name?: string, arguments?: string} $fn */
                $fn = $call['function'] ?? [];
                /** @var string|null $callId */
                $callId = $call['id'] ?? null;
                $toolCalls[] = [
                    'id' => $callId,
                    'name' => $fn['name'] ?? '',
                    'arguments' => $this->jsonArgs( $fn['arguments'] ?? '{}' ),
                ];
            }
        }

        return $toolCalls;
    }


    /**
     * Runs the Responses API tool loop, drained eagerly into a TextResponse (used by OpenAI and xAI).
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Chat messages
     * @param array<string, mixed> $options Pre-filtered request options
     * @return \Aimeos\Prisma\Responses\TextResponse Text response
     */
    protected function responses( string $endpoint, string $defaultModel, array $messages, array $options ) : \Aimeos\Prisma\Responses\TextResponse
    {
        return \Aimeos\Prisma\Responses\TextResponse::fromStream(
            fn( \Aimeos\Prisma\Responses\TextResponse $res ) => $this->runResponses( $res, $endpoint, $defaultModel, $messages, $options )
        )->resolve();
    }


    /**
     * Streams the Responses API tool loop as a lazy TextResponse (used by OpenAI and xAI).
     *
     * Lazy dual of responses(): iterate the returned response for live deltas and tool steps,
     * or call any accessor to drain and assemble the final response.
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Input items
     * @param array<string, mixed> $options Pre-filtered request options
     * @return \Aimeos\Prisma\Responses\TextResponse Lazy streaming text response
     */
    protected function streamResponses( string $endpoint, string $defaultModel, array $messages, array $options ) : \Aimeos\Prisma\Responses\TextResponse
    {
        return \Aimeos\Prisma\Responses\TextResponse::fromStream(
            fn( \Aimeos\Prisma\Responses\TextResponse $res ) => $this->runResponses( $res, $endpoint, $defaultModel, $messages, $options, true )
        );
    }


    /**
     * Builds the request payload for one Responses API turn.
     *
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Input items
     * @param array<string, mixed> $options Provider specific options
     * @param int $step Current step in the tool loop (1-based)
     * @param bool $stream Whether to enable SSE streaming
     * @return array<string, mixed> Request payload
     */
    protected function responseParams( string $defaultModel, array $messages, array $options, int $step, bool $stream ) : array
    {
        $params = [
            'model' => $this->modelName( $defaultModel ),
            'input' => $messages,
        ] + ( $stream ? ['stream' => true] : [] ) + $options;

        if( $this->maxTokens() ) {
            $params['max_output_tokens'] = $this->maxTokens();
        }

        if( $prompt = $this->systemPrompt() ) {
            $params['instructions'] = $prompt;
        }

        if( $effort = $this->effort() ) {
            $params['reasoning'] = ( is_array( $params['reasoning'] ?? null ) ? $params['reasoning'] : [] ) + ['effort' => $effort];
        }

        $params += $this->reasoningParams();

        return $this->applyTools( $params, $step );
    }


    /**
     * Runs the Responses API tool loop, streaming if requested.
     *
     * Single loop shared by write() (drained via responses()) and stream() (iterated lazily).
     *
     * @param \Aimeos\Prisma\Responses\TextResponse $res Response to populate when the loop ends
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param array<int, array<string, mixed>> $messages Input items
     * @param array<string, mixed> $options Provider specific options
     * @param bool $stream Whether to stream the turns
     * @return \Generator<int, mixed> Text deltas and tool steps
     */
    protected function runResponses( \Aimeos\Prisma\Responses\TextResponse $res, string $endpoint, string $defaultModel, array $messages, array $options, bool $stream = false ) : \Generator
    {
        $read = $stream ? $this->readResponse( ... ) : null;

        $turn = function( int $step, array $messages, ?\Aimeos\Prisma\Values\RateLimit &$rateLimit ) use ( $endpoint, $defaultModel, $options, $stream, $read ) {
            return $this->turn( $endpoint, $this->responseParams( $defaultModel, $messages, $options, $step, $stream ), $read, $rateLimit );
        };

        // Responses API expects the output items appended as top-level input items
        $this->applyResponse( $res, yield from $this->toolLoop( $res, $messages, $turn,
            fn( array $result ) => $this->responseData( $result['output'] ?? [] ),
            fn( array $messages, array $result, array $steps ) => array_merge( $messages, $this->replay( $result['output'] ?? [] ), $this->responseSteps( $steps ) )
        ) );
    }


    /**
     * Returns the output items of a Responses API turn to send back as input in the next turn.
     *
     * @param array<int, array<string, mixed>> $output Response output items
     * @return array<int, array<string, mixed>> Input items
     */
    protected function replay( array $output ) : array
    {
        return $output;
    }


    /**
     * Builds content blocks for the Responses API with input images and text.
     *
     * @param string $prompt Text prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Image files
     * @return array<int, array<string, mixed>> Content blocks
     */
    protected function responsesContent( string $prompt, array $files ) : array
    {
        $content = [['type' => 'input_text', 'text' => $prompt]];

        foreach( $files as $file )
        {
            $content[] = [
                'type' => 'input_image',
                'image_url' => $file->uri()
            ];
        }

        return $content;
    }


    /**
     * Builds the Responses API input array from the history and current prompt.
     *
     * @param string $prompt Text prompt for the current turn
     * @param array<int, \Aimeos\Prisma\Files\File> $files Image files for the current turn
     * @return array<int, array<string, mixed>> Input items
     */
    protected function responsesInput( string $prompt, array $files ) : array
    {
        $input = [];

        foreach( $this->history() as $msg )
        {
            $input[] = $msg['role'] === 'assistant'
                ? ['role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => $msg['content']]]]
                : ['role' => 'user', 'content' => $this->responsesContent( $msg['content'], $msg['files'] )];
        }

        $input[] = ['role' => 'user', 'content' => $this->responsesContent( $prompt, $files )];

        return $input;
    }


    /**
     * Runs a structured output request using the chat completions API.
     *
     * Native strict mode sends the schema as a json_schema response format; JSON mode embeds
     * the schema in the prompt and parses the JSON from the response text (default: native).
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param string $prompt User prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Input files
     * @param \Aimeos\Prisma\Schema\Schema $schema Response schema
     * @param array<string, mixed> $options Pre-filtered request options
     * @param string|null $mode Structured output mode ("json"/"structured") or null for automatic
     * @return \Aimeos\Prisma\Responses\TextResponse Text response
     */
    protected function structuredCompletions( string $endpoint, string $defaultModel, string $prompt, array $files, \Aimeos\Prisma\Schema\Schema $schema, array $options, ?string $mode = null ) : \Aimeos\Prisma\Responses\TextResponse
    {
        [$prompt, $options] = $this->structuredRequest( $prompt, $schema, $options, $mode );

        $response = $this->completions(
            $endpoint, $defaultModel,
            $this->messages( $this->content( $prompt, $files ) ),
            $options
        );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    /**
     * Returns the prompt and request options for structured output by chat completions.
     *
     * Native strict mode sends the schema as json_schema response format, JSON mode embeds
     * the schema in the prompt and requests a JSON object (default: native).
     *
     * @param string $prompt User prompt
     * @param \Aimeos\Prisma\Schema\Schema $schema Response schema
     * @param array<string, mixed> $options Pre-filtered request options
     * @param string|null $mode Structured output mode ("json"/"structured") or null for automatic
     * @return array{0: string, 1: array<string, mixed>} Prompt and request options
     */
    protected function structuredRequest( string $prompt, \Aimeos\Prisma\Schema\Schema $schema, array $options, ?string $mode = null ) : array
    {
        if( Mode::from( $mode )->isJson() ) {
            $options['response_format'] = ['type' => 'json_object'];
            return [$schema->toPrompt( $prompt ), $options];
        }

        // Chat completions nest the schema under a "json_schema" key.
        $options['response_format'] = ['type' => 'json_schema', 'json_schema' => $this->structuredSchema( $schema )];
        return [$prompt, $options];
    }


    /**
     * Runs a structured output request using the Responses API.
     *
     * Native strict mode sends the schema as a json_schema text format; JSON mode embeds the
     * schema in the prompt and parses the JSON from the response text (default: native).
     *
     * @param string $endpoint API endpoint path
     * @param string $defaultModel Default model name
     * @param string $prompt User prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Input files
     * @param \Aimeos\Prisma\Schema\Schema $schema Response schema
     * @param array<string, mixed> $options Pre-filtered request options
     * @param string|null $mode Structured output mode ("json"/"structured") or null for automatic
     * @return \Aimeos\Prisma\Responses\TextResponse Text response
     */
    protected function structuredResponses( string $endpoint, string $defaultModel, string $prompt, array $files, \Aimeos\Prisma\Schema\Schema $schema, array $options, ?string $mode = null ) : \Aimeos\Prisma\Responses\TextResponse
    {
        if( Mode::from( $mode )->isJson() ) {
            $options['text'] = ['format' => ['type' => 'json_object']];
            $prompt = $schema->toPrompt( $prompt );
        } else {
            // The Responses API carries the schema fields flat inside "format".
            $options['text'] = ['format' => ['type' => 'json_schema'] + $this->structuredSchema( $schema )];
        }

        $response = $this->responses(
            $endpoint, $defaultModel,
            $this->responsesInput( $prompt, $files ),
            $options
        );

        return $response->withStructured( $this->parseJson( $response->text() ) );
    }


    /**
     * Returns the provider-specific tool_choice value, or null to omit it.
     *
     * The default mapping matches the OpenAI API ("auto"/"required"/"none").
     * Providers supporting only a subset define it in TOOL_CHOICES so the field
     * is omitted for unsupported choices instead of causing an error.
     *
     * @return string|null Mapped tool_choice value or null to omit
     */
    protected function toolChoiceParam() : ?string
    {
        $choice = $this->toolChoice();

        return !static::TOOL_CHOICES || in_array( $choice, static::TOOL_CHOICES, true ) ? $choice : null;
    }


    /**
     * Returns a tool's parameter schema, closed for strict mode when required.
     *
     * OpenAI strict function calling requires "additionalProperties": false on every
     * object and all properties listed as required, so strict tool schemas are run
     * through the same normalization as strict structured output.
     *
     * @param \Aimeos\Prisma\Schema\Schema $schema Tool parameter schema
     * @return array<string, mixed> Tool parameter definition
     */
    protected function toolParameters( \Aimeos\Prisma\Schema\Schema $schema ) : array
    {
        $params = $schema->toArray();

        if( $schema->isStrict() ) {
            $params = $this->requireAll( $this->jsonSchema( $params ) );
        }

        return $params;
    }


    /**
     * Builds tool result messages for the API request.
     *
     * @param array<int, \Aimeos\Prisma\Tools\Step> $results Tool execution results
     * @return array<int, array<string, mixed>> Formatted tool result messages
     */
    protected function toolResults( array $results ) : array
    {
        $messages = [];

        foreach( $results as $step )
        {
            $messages[] = [
                'role' => 'tool',
                'tool_call_id' => $step->id(),
                'content' => $step->result(),
            ];
        }

        return $messages;
    }


    /**
     * Builds the tools parameter for the API request.
     *
     * @param array<string, mixed> $params Request payload
     * @return array<int, array<string, mixed>> Formatted tools definition
     */
    protected function toolsParam( array $params = [] ) : array
    {
        $tools = [];
        $op = isset( $params['response_format'] ) || isset( $params['text']['format'] ) ? self::STRUCT : self::GEN;
        $responses = isset( $params['input'] );

        foreach( $this->tools() as $tool )
        {
            $function = [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'parameters' => $this->toolParameters( $tool->schema() ),
            ];

            $tools[] = $responses
                ? ['type' => 'function'] + $function + ['strict' => $tool->schema()->isStrict()]
                : ['type' => 'function', 'function' => $function];
        }

        return array_merge( $tools, $this->mapProviderTools( static::PROVIDER_TOOL_MAP, $op ) );
    }


    /**
     * Splits a list of "thinking" and "text" content blocks into the answer and the reasoning.
     *
     * @param mixed $content Message content or streamed content delta
     * @return array{mixed, string} Answer and reasoning text, any other content is returned unchanged
     */
    private function splitContent( mixed $content ) : array
    {
        if( !is_array( $content ) || !$content || !array_is_list( $content ) ) {
            return [$content, ''];
        }

        $thinking = '';

        foreach( $content as $block )
        {
            // JSON data returned as content must not be mistaken for content blocks
            if( !is_array( $block ) || !in_array( $block['type'] ?? null, ['text', 'thinking', 'reference'], true ) ) {
                return [$content, ''];
            }

            $thinking .= implode( '', $this->texts( $block['thinking'] ?? null ) );
        }

        return [implode( '', $this->texts( $content ) ), $thinking];
    }


    /**
     * Populates a TextResponse from a chat completions API result.
     *
     * Shared by the non-streaming and streaming paths so both assemble the same final response.
     *
     * @param \Aimeos\Prisma\Responses\TextResponse $res Response to populate
     * @param array<string, mixed> $result API response data
     * @return void No return value; updates the supplied response
     */
    private function applyCompletion( \Aimeos\Prisma\Responses\TextResponse $res, array $result ) : void
    {
        /** @var array<int, array<string, mixed>> $choices */
        $choices = $result['choices'] ?? [];
        /** @var array<string, mixed> $lastMsg */
        $lastMsg = $choices[0]['message'] ?? [];
        // DeepSeek/Groq use "reasoning_content", OpenRouter uses "reasoning", Mistral "thinking" content blocks
        $thinking = $lastMsg['reasoning_content'] ?? $lastMsg['reasoning'] ?? $this->splitContent( $lastMsg['content'] ?? null )[1];
        $meta = $result;
        unset( $meta['choices'], $meta['usage'] );

        if( $thinking ) {
            $meta['thinking'] = $thinking;
        }

        // OpenRouter returns encrypted reasoning blocks for multi-turn continuity
        if( isset( $lastMsg['reasoning_details'] ) ) {
            $meta['reasoning_details'] = $lastMsg['reasoning_details'];
        }

        /** @var array<string, mixed> $usage */
        $usage = $result['usage'] ?? [];

        $res->withCitations( $this->completionCitations( $result ) )
            ->withReason( $this->completionReason( $choices[0]['finish_reason'] ?? null ) )
            ->withUsage( $this->tokens( $usage, ['total_tokens'] ), $usage )
            ->withMeta( $meta );
    }


    /**
     * Builds citation values from the flat URL list some chat completions gateways return.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, \Aimeos\Prisma\Values\Citation> Citations
     */
    private function completionCitations( array $result ) : array
    {
        $citations = [];

        if( is_array( $result['citations'] ?? null ) ) {
            foreach( $result['citations'] as $url ) {
                $citations[] = new \Aimeos\Prisma\Values\Citation( url: is_string( $url ) ? $url : null );
            }
        }

        return $citations;
    }


    /**
     * Maps a chat completions finish_reason to a response reason constant.
     *
     * @param mixed $finish API finish_reason value
     * @return string Response reason constant
     */
    private function completionReason( mixed $finish ) : string
    {
        return match( $finish ) {
            'stop' => \Aimeos\Prisma\Responses\TextResponse::STOP,
            'tool_calls' => \Aimeos\Prisma\Responses\TextResponse::TOOL,
            'length' => \Aimeos\Prisma\Responses\TextResponse::LENGTH,
            'content_filter' => \Aimeos\Prisma\Responses\TextResponse::CONTENT,
            default => \Aimeos\Prisma\Responses\TextResponse::UNKNOWN,
        };
    }


    /**
     * Extracts text content from chat completions choices.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, string> Extracted texts
     */
    private function completionTexts( array $result ) : array
    {
        $texts = [];

        /** @var array<int, array<string, mixed>> $choices */
        $choices = $result['choices'] ?? [];

        foreach( $choices as $data )
        {
            /** @var array<string, mixed> $msg */
            $msg = $data['message'] ?? [];
            [$text] = $this->splitContent( $msg['content'] ?? null );

            // Some OpenAI-compatible gateways (e.g. Cloudflare Workers AI) return the
            // content as an object/array instead of a string; serialize it so text() and
            // structured output (json_decode of the text) keep working.
            if( is_array( $text ) ) {
                $text = json_encode( $text );
            }

            if( $text !== null && $text !== '' ) {
                $texts[] = $text;
            }
        }

        return $texts;
    }


    /**
     * Recursively lists every property of an object in its "required" array.
     *
     * OpenAI strict mode requires all properties to be listed as required;
     * optional fields are expressed as nullable types instead.
     *
     * @param array<string, mixed> $schema JSON Schema definition
     * @return array<string, mixed> Schema with all properties required
     */
    private function requireAll( array $schema ) : array
    {
        if( isset( $schema['properties'] ) && is_array( $schema['properties'] ) )
        {
            $schema['required'] = array_keys( $schema['properties'] );
            $schema['properties'] = array_map( fn( array $prop ) => $this->requireAll( $prop ), $schema['properties'] );
        }

        if( isset( $schema['items'] ) && is_array( $schema['items'] ) ) {
            $schema['items'] = $this->requireAll( $schema['items'] );
        }

        if( isset( $schema['anyOf'] ) && is_array( $schema['anyOf'] ) ) {
            $schema['anyOf'] = array_map( fn( array $sub ) => $this->requireAll( $sub ), $schema['anyOf'] );
        }

        if( isset( $schema['$defs'] ) && is_array( $schema['$defs'] ) ) {
            $schema['$defs'] = array_map( fn( array $sub ) => $this->requireAll( $sub ), $schema['$defs'] );
        }

        return $schema;
    }


    /**
     * Builds the strict-mode json_schema descriptor shared by both structured output APIs.
     *
     * Closes every object with the provider's jsonSchema() normalization and, in strict mode,
     * lists all properties as required, then returns the name/strict/schema triple that the chat
     * completions and Responses APIs each wrap in their own envelope.
     *
     * @param \Aimeos\Prisma\Schema\Schema $schema Response schema
     * @return array{name: string, strict: bool, schema: array<string, mixed>} Schema descriptor
     */
    private function structuredSchema( \Aimeos\Prisma\Schema\Schema $schema ) : array
    {
        $json = $this->jsonSchema( $schema->toArray() );

        return [
            'name' => $schema->name(),
            'strict' => $schema->isStrict(),
            'schema' => $schema->isStrict() ? $this->requireAll( $json ) : $json,
        ];
    }


    /**
     * Parses texts and tool calls from the Responses API output.
     *
     * @param array<int, array<string, mixed>> $output Response output blocks
     * @return array{array<int, string>, array<int, array<string, mixed>>} Texts and tool calls
     */
    private function responseData( array $output ) : array
    {
        $texts = [];
        $toolCalls = [];

        foreach( $output as $data )
        {
            if( ( $data['type'] ?? '' ) === 'function_call' ) {
                $toolCalls[] = [
                    'id' => $data['call_id'] ?? null,
                    'name' => $data['name'] ?? '',
                    'arguments' => $this->jsonArgs( $data['arguments'] ?? '{}' ),
                ];
                continue;
            }

            array_push( $texts, ...$this->texts( $data['content'] ?? [] ) );
        }

        return [$texts, $toolCalls];
    }


    /**
     * Parses thinking and citations from the Responses API output.
     *
     * @param array<int, array<string, mixed>> $output Response output blocks
     * @param array<int, string|null> $texts Extracted text content
     * @return array{thinking: string|null, citations: array<int, \Aimeos\Prisma\Values\Citation>} Parsed output
     */
    private function responseOutput( array $output, array $texts ) : array
    {
        $thinking = null;

        /** @var array<int, \Aimeos\Prisma\Values\Citation> */
        $citations = [];
        $fullText = null;

        foreach( $output as $data )
        {
            if( ( $data['type'] ?? '' ) === 'reasoning' ) {
                /** @var array<int, array<string, mixed>> $summaries */
                $summaries = $data['summary'] ?? [];
                foreach( $summaries as $summary ) {
                    /** @var string $text */
                    $text = $summary['text'] ?? '';
                    $thinking .= $text;
                }
            }

            // Perplexity Agent API lists the web search sources as a separate output item
            if( ( $data['type'] ?? '' ) === 'search_results' ) {
                foreach( $data['results'] ?? [] as $item ) {
                    $citations[] = new \Aimeos\Prisma\Values\Citation( title: $item['title'] ?? null, url: $item['url'] ?? null );
                }
            }

            foreach( $data['content'] ?? [] as $content )
            {
                foreach( $content['annotations'] ?? [] as $ann )
                {
                    if( ( $ann['type'] ?? '' ) === 'url_citation' )
                    {
                        $fullText ??= implode( '', $texts );
                        $start = $ann['start_index'] ?? null;
                        $end = $ann['end_index'] ?? null;
                        $cited = is_int( $start ) && is_int( $end ) ? mb_substr( $fullText, $start, $end - $start ) : null;

                        $citations[] = new \Aimeos\Prisma\Values\Citation(
                            title: $ann['title'] ?? null,
                            url: $ann['url'] ?? null,
                            text: $cited ?: null,
                        );
                    }
                }
            }
        }

        return ['thinking' => $thinking, 'citations' => $citations];
    }


    /**
     * Populates a TextResponse from a Responses API result.
     *
     * Shared by the non-streaming and streaming paths so both assemble the same final response.
     * Must run after toolLoop() added the texts, which the citation offsets refer to.
     *
     * @param \Aimeos\Prisma\Responses\TextResponse $res Response to populate
     * @param array<string, mixed> $result API response data
     * @return void No return value; updates the supplied response
     */
    private function applyResponse( \Aimeos\Prisma\Responses\TextResponse $res, array $result ) : void
    {
        $parsed = $this->responseOutput( $result['output'] ?? [], array_values( $res->texts() ) );

        $meta = $result;
        unset( $meta['output'], $meta['usage'] );

        if( $parsed['thinking'] ) {
            $meta['thinking'] = $parsed['thinking'];
        }

        /** @var array<string, mixed> $usage */
        $usage = $result['usage'] ?? [];

        $res->withCitations( $parsed['citations'] )
            ->withReason( $this->responseReason( $result['status'] ?? null ) )
            ->withUsage( $this->tokens( $usage, ['total_tokens'] ), $usage )
            ->withMeta( $meta );
    }


    /**
     * Maps a Responses API status to a response reason constant.
     *
     * @param mixed $status API response status value
     * @return string Response reason constant
     */
    private function responseReason( mixed $status ) : string
    {
        return match( $status ) {
            'completed' => \Aimeos\Prisma\Responses\TextResponse::STOP,
            'incomplete' => \Aimeos\Prisma\Responses\TextResponse::LENGTH,
            'failed' => \Aimeos\Prisma\Responses\TextResponse::ERROR,
            default => \Aimeos\Prisma\Responses\TextResponse::UNKNOWN,
        };
    }


    /**
     * Builds tool result messages for the Responses API.
     *
     * @param array<int, \Aimeos\Prisma\Tools\Step> $results Tool execution results
     * @return array<int, array<string, mixed>> Formatted tool result messages
     */
    private function responseSteps( array $results ) : array
    {
        $messages = [];

        foreach( $results as $step )
        {
            $messages[] = [
                'type' => 'function_call_output',
                'call_id' => $step->id(),
                'output' => $step->result(),
            ];
        }

        return $messages;
    }


    /**
     * Streams a chat completions request, yielding each text delta and returning the result.
     *
     * Accumulates the content, reasoning, citations and tool call argument fragments into a
     * result shaped like a regular chat completions response, returned via the generator value.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open SSE body for this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function readCompletion( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        $content = '';
        $reasoning = '';
        $thinking = '';
        $finish = null;
        /** @var array<string, mixed> $meta */
        $meta = [];
        /** @var array<string, mixed> $usage */
        $usage = [];
        /** @var array<int, mixed> $citations */
        $citations = [];
        /** @var array<int, array<string, mixed>> $tools */
        $tools = [];
        $current = 0;

        foreach( $this->streamData( $body ) as $event )
        {
            // accumulate the envelope fields (id, model, ...) so meta() matches the non-streaming
            // response; the transient choices/usage/citations are re-added below instead
            $meta = array_diff_key( $event, ['choices' => true, 'usage' => true, 'citations' => true] ) + $meta;

            if( isset( $event['usage'] ) && is_array( $event['usage'] ) ) {
                $usage = $event['usage'];
            }

            if( isset( $event['citations'] ) && is_array( $event['citations'] ) ) {
                $citations = $event['citations'];
            }

            /** @var array<string, mixed> $choice */
            $choice = $event['choices'][0] ?? [];

            $finish = $choice['finish_reason'] ?? $finish;

            /** @var array<string, mixed> $delta */
            $delta = $choice['delta'] ?? [];

            // Mistral reasoning models stream "thinking" and "text" blocks instead of a string
            [$text, $part] = $this->splitContent( $delta['content'] ?? null );
            $thinking .= $part;

            if( is_string( $text ) && $text !== '' )
            {
                $content .= $text;
                yield $text;
            }

            // DeepSeek/Groq stream "reasoning_content", OpenRouter streams "reasoning"
            $reasoningDelta = $delta['reasoning_content'] ?? $delta['reasoning'] ?? null;

            if( is_string( $reasoningDelta ) ) {
                $reasoning .= $reasoningDelta;
            }

            /** @var array<int, array<string, mixed>> $calls */
            $calls = $delta['tool_calls'] ?? [];

            foreach( $calls as $call )
            {
                // correlate each fragment to its call by the provider-supplied index,
                // falling back to the current slot when it is omitted or invalid
                $i = $this->streamSlot( $call['index'] ?? $current, count( $tools ), $current );
                $current = $i;
                $tools[$i] ??= ['id' => null, 'type' => 'function', 'function' => ['name' => '', 'arguments' => '']];

                $tools[$i]['id'] = $call['id'] ?? $tools[$i]['id'];
                $tools[$i]['function']['name'] = $call['function']['name'] ?? $tools[$i]['function']['name'];
                $tools[$i]['function']['arguments'] .= $call['function']['arguments'] ?? '';
            }
        }

        $message = ['role' => 'assistant', 'content' => $content !== '' ? $content : null];

        if( $reasoning !== '' ) {
            $message['reasoning_content'] = $reasoning;
        }

        // keep the block format because the message is sent back to the provider after tool calls
        if( $thinking !== '' )
        {
            $message['content'] = array_merge(
                [['type' => 'thinking', 'thinking' => [['type' => 'text', 'text' => $thinking]]]],
                $content !== '' ? [['type' => 'text', 'text' => $content]] : []
            );
        }

        if( $tools )
        {
            ksort( $tools );
            $message['tool_calls'] = array_values( $tools );
        }

        // Report the same "object" the non-streamed response does, not the per-chunk variant.
        if( ( $meta['object'] ?? null ) === 'chat.completion.chunk' ) {
            $meta['object'] = 'chat.completion';
        }

        /** @var array<string, mixed> $result */
        $result = $meta + [
            'choices' => [['message' => $message, 'finish_reason' => $finish]],
            'usage' => $usage,
        ];

        if( $citations ) {
            $result['citations'] = $citations;
        }

        return $result;
    }


    /**
     * Streams a Responses API request, yielding each text delta and returning the result.
     *
     * Captures the final response envelope (output, usage, status, ...), returned via the
     * generator value so the shared result builder can reuse it.
     *
     * @param \Psr\Http\Message\StreamInterface $body Open SSE body for this turn
     * @return \Generator<int, string, mixed, array<string, mixed>> Text deltas, returning the reassembled result
     */
    private function readResponse( \Psr\Http\Message\StreamInterface $body ) : \Generator
    {
        /** @var array<string, mixed> $result */
        $result = [];

        foreach( $this->streamData( $body ) as $event )
        {
            if( ( $event['type'] ?? '' ) === 'response.output_text.delta' )
            {
                $delta = $event['delta'] ?? '';

                if( is_string( $delta ) && $delta !== '' ) {
                    yield $delta;
                }
            }
            elseif( isset( $event['response'] ) && is_array( $event['response'] ) )
            {
                /** @var array<string, mixed> $response */
                $response = $event['response'];
                $result = $response;
            }
        }

        return $result;
    }
}
