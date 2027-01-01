<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Vectorize;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Requesty as Base;
use Aimeos\Prisma\Responses\VectorResponse;


class Requesty extends Base implements Stream, Structure, Vectorize, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'chat/completions';
    protected const MODEL = 'openai/gpt-6-luna';
    protected const OPTIONS = [
        'temperature', 'top_p', 'frequency_penalty', 'presence_penalty', 'stop', 'user', 'reasoning'
    ];


    public function vectorize( array $texts, ?int $size = null, array $options = [] ) : VectorResponse
    {
        $options = $this->allowed( $options, ['encoding_format', 'user'] );

        return $this->embeddings( 'embeddings', 'openai/text-embedding-3-small', $texts, $size, $options );
    }
}
