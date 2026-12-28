<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Psr\Http\Message\ResponseInterface;


class Deepseek extends Base
{
    use CallsTools;
    use OpenaiApi;

    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.deepseek.com' ) );
    }


    /**
     * Maps the tool choice to the values supported by DeepSeek.
     *
     * DeepSeek only supports "auto"; forcing or disabling tools is omitted.
     *
     * @return string|null Mapped tool_choice value or null to omit
     */
    protected function toolChoiceParam() : ?string
    {
        return $this->toolChoice() === self::AUTO ? 'auto' : null;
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
