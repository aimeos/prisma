<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Openrouter as Base;


class Openrouter extends Base implements Stream, Structure, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'api/v1/chat/completions';
    protected const MODEL = '~openai/gpt-sol-latest';
    protected const OPTIONS = ['temperature', 'top_p', 'frequency_penalty', 'presence_penalty', 'reasoning'];
}
