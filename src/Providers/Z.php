<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;


class Z extends Base
{
    use CallsTools;
    use OpenaiApi;

    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search'],
    ];


    public function __construct( array $config )
    {
        $this->header( 'Authorization', 'Bearer ' . $this->apiKey( $config ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.z.ai' ) );
    }


    /**
     * Maps the tool choice to values known by Z.AI.
     *
     * The Chat Completion API currently exposes `auto` only in the supported values;
     * forcing another mode is omitted to avoid rejected requests.
     *
     * @return string|null Mapped tool_choice value or null to omit
     */
    protected function toolChoiceParam() : ?string
    {
        return $this->toolChoice() === self::AUTO ? 'auto' : null;
    }
}
