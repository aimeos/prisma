<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\File;
use Aimeos\Prisma\Files\Image;


class Anthropic extends Base
{
    use CallsTools { mapProviderTools as baseMapProviderTools; }


    /** @var array<string, array<string, mixed>> */
    private static array $providerToolMap = [
        'web_search' => ['type' => 'web_search_20250305', 'name' => 'web_search', 'options' => ['allowed_domains', 'blocked_domains', 'user_location']],
        'code_execution' => ['type' => 'code_execution_20250825', 'name' => 'code_execution', 'options' => []],
        'web_fetch' => ['type' => 'web_fetch_20250910', 'name' => 'web_fetch', 'options' => []],
    ];


    public function __construct( array $config )
    {
        // Gateways serving the Messages API, like Bedrock's "/anthropic/" endpoint, take the key as bearer token
        $this->config( $config, 'auth' ) === 'bearer'
            ? $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) )
            : $this->header( 'x-api-key', $this->apiKey( $config ) );
        $this->header( 'anthropic-version', '2023-06-01' );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.anthropic.com' ) );
    }


    /**
     * Builds the content block of a file in Anthropic format.
     *
     * @param File $file Image or document file
     * @return array<string, mixed> Image or document block using the URL or the content of the file
     */
    protected function block( File $file ) : array
    {
        $mime = null;
        $url = $file->publicUrl();
        $pdf = $url !== null && str_ends_with( strtolower( (string) parse_url( $url, PHP_URL_PATH ) ), '.pdf' );

        // content first, so the mime type of URL files is detected from it without another request
        $data = $url ? null : $file->base64();

        // A URL source doesn't need the mime, so an undeterminable type just defaults
        // to an image block (the long-standing default) instead of failing; a base64
        // source needs the mime for media_type, where a genuine mismatch must surface.
        // Public image URLs are image blocks anyway, so they aren't requested at all.
        if( !$url || $pdf || !( $file instanceof Image ) )
        {
            try {
                $mime = $file->mimeType();
            } catch( PrismaException $e ) {
                if( !$url ) {
                    throw $e;
                }
            }
        }

        // An explicit image mime is authoritative; otherwise a PDF mime, or a ".pdf" URL
        // path when the type can't be probed, maps to a document block without fetching
        // the whole file.
        $image = $mime !== null && str_starts_with( $mime, 'image/' );
        $document = !$image && ( $mime === 'application/pdf' || $pdf );

        return [
            'type' => $document ? 'document' : 'image',
            'source' => $url
                ? ['type' => 'url', 'url' => $url]
                : ['type' => 'base64', 'media_type' => $mime, 'data' => $data],
        ];
    }


    /**
     * Builds content blocks with images and text in Anthropic format.
     *
     * The prompt follows the files unless $first is set; an empty prompt adds no text block
     * as Anthropic rejects empty ones.
     *
     * @param string $prompt Text prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Image files
     * @param bool $first TRUE to send the prompt before the files
     * @return array<int, array<string, mixed>> Content blocks
     */
    protected function content( string $prompt, array $files, bool $first = false ) : array
    {
        $content = array_map( fn( File $file ) => $this->block( $file ), array_values( $files ) );
        $text = $prompt !== '' ? [['type' => 'text', 'text' => $prompt]] : [];

        return $first ? array_merge( $text, $content ) : array_merge( $content, $text );
    }


    /**
     * Maps the conversation history to Anthropic messages.
     *
     * @return array<int, array<string, mixed>> History messages
     */
    protected function mapMessages() : array
    {
        $messages = [];

        foreach( $this->history() as $msg )
        {
            $messages[] = $msg['role'] === 'assistant'
                ? ['role' => 'assistant', 'content' => $msg['content']]
                : ['role' => 'user', 'content' => $this->content( $msg['content'], $msg['files'] )];
        }

        return $messages;
    }


    /**
     * @param array<string, array<string, mixed>> $map
     * @param string $op Request operation
     * @return array<int, array<string, mixed>>
     */
    protected function mapProviderTools( array $map, string $op = self::GEN ) : array
    {
        $tools = $this->baseMapProviderTools( $map, $op );

        foreach( $this->providerTools() as $tool )
        {
            if( $tool->limit() < PHP_INT_MAX )
            {
                foreach( $tools as &$entry )
                {
                    if( isset( $map[$tool->name()] ) && ( $entry['type'] ?? '' ) === ( $map[$tool->name()]['type'] ?? '' ) ) {
                        $entry['max_uses'] = $tool->limit();
                    }
                }
            }
        }

        return $tools;
    }


    /**
     * Parses tool calls from Anthropic API response.
     *
     * @param array<string, mixed> $result API response data
     * @return array<int, array{id: string|null, name: string, arguments: array<string, mixed>}> Parsed tool calls
     */
    protected function toolCalls( array $result ) : array
    {
        $toolCalls = [];

        /** @var array<int, array<string, mixed>> $content */
        $content = $result['content'] ?? [];

        foreach( $content as $block )
        {
            if( ( $block['type'] ?? '' ) === 'tool_use' ) {
                /** @var string|null $id */
                $id = $block['id'] ?? null;
                /** @var string $name */
                $name = $block['name'] ?? '';
                // A scalar/null "input" would break the array contract downstream, so
                // anything that is not an array is normalized to an empty argument map.
                $input = is_array( $block['input'] ?? null ) ? $block['input'] : [];

                $toolCalls[] = [
                    'id' => $id,
                    'name' => $name,
                    'arguments' => $input,
                ];
            }
        }

        return $toolCalls;
    }


    /**
     * Builds tool result messages in Anthropic format.
     *
     * @param array<int, \Aimeos\Prisma\Tools\Step> $results Tool execution results
     * @return array<int, array<string, mixed>> Formatted tool result messages
     */
    protected function toolResults( array $results ) : array
    {
        $content = [];

        foreach( $results as $step )
        {
            $content[] = [
                'type' => 'tool_result',
                'tool_use_id' => $step->id(),
                'content' => $step->result(),
            ];
        }

        return [['role' => 'user', 'content' => $content]];
    }


    /**
     * Builds the tools parameter in Anthropic format.
     *
     * @return array<int, array<string, mixed>> Formatted tools definition
     */
    protected function toolsParam() : array
    {
        $tools = [];

        foreach( $this->tools() as $tool )
        {
            $definition = [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'input_schema' => $tool->schema()->toArray(),
            ];

            // Anthropic's fine-grained tool streaming sends the tool input incrementally for
            // lower latency on large arguments; enable it per tool via
            // ->with(['eager_input_streaming' => true]).
            if( $tool->options()['eager_input_streaming'] ?? false ) {
                $definition['eager_input_streaming'] = true;
            }

            $tools[] = $definition;
        }

        return array_merge( $tools, $this->mapProviderTools( self::$providerToolMap ) );
    }
}
