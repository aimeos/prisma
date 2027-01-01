<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Aiapinetwork as Base;
use Aimeos\Prisma\Responses\VectorResponse;


class Aiapinetwork extends Base implements Stream, Structure, Vectorize, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'chat/completions';
    protected const MODEL = 'deepseek-v4.1-flash';
    protected const OPTIONS = [
        'temperature', 'top_p', 'frequency_penalty', 'presence_penalty', 'stop', 'user', 'reasoning_effort'
    ];


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $options = $this->allowed( $options, ['encoding_format'] );

        return $this->embeddings( 'embeddings', 'text-embedding-3-large', $texts, $size, $options );
    }
}
