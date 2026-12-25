<?php

namespace Aimeos\Prisma\Providers\Image;

use Aimeos\Prisma\Concerns\HasImageResponse;
use Aimeos\Prisma\Concerns\HasImageSize;
use Aimeos\Prisma\Contracts\Image\Imagine;
use Aimeos\Prisma\Providers\Martllm as Base;
use Aimeos\Prisma\Responses\FileResponse;


/**
 * Image models of the MartLLM API.
 *
 * Uses Seedream 5.5 (its edit model with reference images) unless another model is set
 * by model(). The size option is mapped to the closest common aspect ratio and the native
 * aspect_ratio, max_cost, metadata, n and resolution options are passed through. The
 * images are returned inline, so no download with the API key is needed.
 */
class Martllm extends Base implements Imagine
{
    use HasImageResponse;
    use HasImageSize;

    // Common aspect ratios of the image models
    private const RATIOS = ['1:1', '3:2', '2:3', '4:3', '3:4', '16:9', '9:16', '21:9'];


    public function imagine( string $prompt, array $images = [], array $options = [] ) : FileResponse
    {
        $options = $this->resize( $options, self::RATIOS, fn( $ratio ) => ['aspect_ratio' => $ratio] );
        $refs = $this->uris( $images );

        $request = [
            'model' => $this->modelName( $refs ? 'bytedance/seedream-v5-5-edit' : 'bytedance/seedream-v5-5' ),
            'prompt' => $prompt,
        ] + $this->allowed( $options, ['aspect_ratio', 'max_cost', 'metadata', 'n', 'resolution'] );

        if( $refs ) {
            $request['input_images'] = $refs;
        }

        $request['response_format'] = 'b64_json';

        $response = $this->client()->post( $refs ? 'images/edits' : 'images/generations', ['json' => $request] );
        $files = $this->toFileResponse( $response );

        // MartLLM reports the cost in USD instead of tokens
        $usage = array_diff_key( $files->usage()->all(), ['used' => null] );
        $cost = $usage['cost_usd'] ?? null;

        return $files->withUsage( is_numeric( $cost ) ? (float) $cost : null, $usage );
    }
}
