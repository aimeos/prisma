<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Ollama as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Responses\VectorResponse;
use Aimeos\Prisma\Schema\Schema;


class Ollama extends Base implements Stream, Structure, Vectorize, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'v1/chat/completions';
    protected const MODEL = 'llama4';
    protected const OPTIONS = ['temperature', 'top_p', 'frequency_penalty', 'presence_penalty', 'think'];


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, self::OPTIONS );

        return $this->structuredCompletions( self::ENDPOINT, self::MODEL, $prompt, $files, $schema, $options, 'json' );
    }


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        return $this->embeddings( 'v1/embeddings', 'nomic-embed-text-v2-moe', $texts, $size, [] );
    }
}
