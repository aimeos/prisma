<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Kimi as Base;


class Kimi extends Base implements Stream, Structure, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'v1/chat/completions';
    protected const MODEL = 'kimi-k3.1-pro';
    protected const OPTIONS = [
        'reasoning_effort', 'thinking', 'stop', 'logprobs', 'top_logprobs',
        'prediction', 'prompt_cache_key', 'safety_identifier',
    ];
}
