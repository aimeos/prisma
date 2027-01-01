<?php

namespace Aimeos\Prisma\Providers\Text;

use Aimeos\Prisma\Concerns\ChatCompletions;
use Aimeos\Prisma\Contracts\Text\Stream;
use Aimeos\Prisma\Contracts\Text\Structure;
use Aimeos\Prisma\Contracts\Text\Write;
use Aimeos\Prisma\Providers\Groq as Base;


class Groq extends Base implements Stream, Structure, Write
{
    use ChatCompletions;


    protected const ENDPOINT = 'openai/v1/chat/completions';
    protected const MODEL = 'openai/gpt-oss-120b';
    protected const OPTIONS = ['temperature', 'top_p', 'frequency_penalty', 'presence_penalty'];
}
