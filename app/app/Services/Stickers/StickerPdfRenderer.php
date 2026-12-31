<?php

namespace App\Services\Stickers;

interface StickerPdfRenderer
{
    /** @param array<string, mixed> $job Server-generated render data; never client HTML. */
    public function render(array $job): string;
}
