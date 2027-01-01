<?php

namespace Aimeos\Prisma\Providers;

use Aimeos\Prisma\Concerns\CallsTools;
use Aimeos\Prisma\Concerns\OpenaiApi;
use Aimeos\Prisma\Exceptions\PrismaException;
use Aimeos\Prisma\Files\Video;


class Meta extends Base
{
    use CallsTools;
    use OpenaiApi;


    protected const PROVIDER_TOOL_MAP = [
        'web_search' => ['type' => 'web_search', 'options' => ['search_context_size', 'user_location']],
    ];

    protected const TOOL_CHOICES = [self::AUTO];


    public function __construct( array $config )
    {
        if( !isset( $config['api_key'] ) ) {
            throw new PrismaException( 'No API key' );
        }

        $this->header( 'Authorization', 'Bearer ' . $this->config( $config, 'api_key' ) );
        $this->baseUrl( $this->config( $config, 'url', 'https://api.meta.ai' ) );
    }


    /**
     * Returns "max_completion_tokens" which replaces the deprecated "max_tokens" parameter.
     *
     * @return string Parameter name
     */
    protected function maxTokensParam() : string
    {
        return 'max_completion_tokens';
    }


    /**
     * Builds Meta chat content with video support.
     *
     * @param string $prompt Text prompt
     * @param array<int, \Aimeos\Prisma\Files\File> $files Input media files
     * @return array<int, array<string, mixed>> Content blocks
     */
    protected function content( string $prompt, array $files ) : array
    {
        $content = [];

        foreach( $files as $file )
        {
            $type = $file instanceof Video ? 'video_url' : 'image_url';
            $url = $file->uri();

            $content[] = ['type' => $type, $type => ['url' => $url]];
        }

        $content[] = ['type' => 'text', 'text' => $prompt];

        return $content;
    }


    /**
     * Returns the reasoning effort levels.
     *
     * Muse models reject "none", so disabled reasoning uses "minimal" instead.
     *
     * @return array<int, string|null> Effort levels for disabled reasoning, small, medium and large budgets
     */
    protected function effortLevels() : array
    {
        return ['minimal', 'low', 'medium', 'high'];
    }
}
