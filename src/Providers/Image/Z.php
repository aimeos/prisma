<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageResponse;
use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Providers\Z as Base;
use Aimeos\Prisma\Responses\FileResponse;


class Z extends Base implements Imagine
{
    use HasImageResponse;
    use HasImageSize;


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->sanitize(
            $this->resize( $this->allowed( $options, ['quality', 'size', 'user_id'] ),
                fn( $width, $height ) => $width % 32 + $height % 32 === 0 && min( $width, $height ) >= 512 && max( $width, $height ) <= 2048
            ),
            ['quality' => ['hd', 'standard']]
        );

        $response = $this->client()->post( 'api/paas/v4/images/generations', [
            'json' => ['model' => $this->modelName( 'glm-image' ), 'prompt' => $prompt] + $options
        ] );

        return $this->toFileResponse( $response );
    }
}
