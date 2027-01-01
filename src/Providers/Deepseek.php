<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Psr\Http\Message\ResponseInterface;


class Deepseek extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const TOOL_CHOICES = [self::AUTO];


    public function __construct( array $config )
    {
        $this->bearer( $config, 'https://api.deepseek.com' );
    }


    /**
     * Maps provider-agnostic reasoning control to DeepSeek's thinking option.
     *
     * @return array<string, mixed>
     */
    protected function reasoningParams() : array
    {
        return $this->reasoningEnabled() === false ? ['thinking' => ['type' => 'disabled']] : [];
    }
}
