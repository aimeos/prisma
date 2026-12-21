<?php

namespace Aimeos\Prisma\Contracts\Video;

use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Responses\FileResponse;


interface Isolate
{
    /**
     * Remove the video background.
     *
     * @param Video $video Input video object
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Response file
     */
    public function isolate( Video $video, array $options = [] ) : FileResponse;
}
