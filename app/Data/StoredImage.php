<?php

namespace App\Data;

/**
 * An image saved on the private disk: the display version and its thumbnail.
 */
readonly class StoredImage
{
    public function __construct(
        public string $path,
        public string $thumbnailPath,
        public int $width,
        public int $height,
    ) {
        //
    }
}
