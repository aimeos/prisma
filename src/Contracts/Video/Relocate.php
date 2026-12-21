<?php

namespace Aimeos\Prisma\Contracts\Video;

use Aimeos\Prisma\Files\Image;
use Aimeos\Prisma\Files\Video;
use Aimeos\Prisma\Responses\FileResponse;


interface Relocate
{
    /**
     * Place the foreground object on a new background.
     *
     * @param Video $video Input video with foreground object
     * @param Image|Video $bgfile Background image or video
     * @param array<string, mixed> $options Provider specific options
     * @return FileResponse Response file
     */
    public function relocate( Video $video, Image|Video $bgfile, array $options = [] ) : FileResponse;
}
