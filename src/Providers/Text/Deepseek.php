<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Deepseek as Base;
use Aimeos\Prisma\Responses\TextResponse;
use Aimeos\Prisma\Schema\Schema;


class Deepseek extends Base implements Stream, Structure, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'v1/chat/completions';
    protected const MODEL = 'deepseek-flash';
    protected const OPTIONS = [
        'temperature', 'top_p', 'frequency_penalty', 'presence_penalty',
        'thinking', 'reasoning_effort', 'stop'
    ];


    public function structure( string $prompt, Schema $schema, array $files = [], array $options = [] ) : TextResponse
    {
        $options = $this->allowed( $options, self::OPTIONS );

        return $this->structuredCompletions( self::ENDPOINT, self::MODEL, $prompt, $files, $schema, $options, 'json' );
    }
}
