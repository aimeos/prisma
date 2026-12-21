<?php

namespace Aimeos\Prisma\Contracts\Video;

use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Responses\FileResponse;


interface Erase
{
    /**
     * Erase parts of the video.
     *
     * @param Video $video Input video object
     * @param Video $mask Mask video object
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Response file
     */
    public function erase( Video $video, Video $mask, array $options = [] ) : FileResponse;
}
