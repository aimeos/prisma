<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Psr\Http\Message\ResponseInterface;


class Xai extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search', 'options' => ['blocked_domains' => 'excluded_domains', 'search_context_size']],
        'code_execution' => ['type' => 'code_interpreter', 'options' => []],
    ];


    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.x.ai' ) );
    }


    /**
     * Maps the tool choice to the values supported by xAI.
     *
     * xAI supports "auto" and "required" but not "none", which is omitted.
     *
     * @return string|null Mapped tool_choice value or null to omit
     */
    protected function toolChoiceParam() : ?string
    {
        return match( $this->toolChoice() ) {
            self::AUTO => 'auto',
            self::REQUIRED => 'required',
            default => null,
        };
    }


}
