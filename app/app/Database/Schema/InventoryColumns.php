<?php

namespace App\Database\Schema;

use Illuminate\Database\Schema\Blueprint;

final class InventoryColumns
{
    public static function register(): void
    {
        Blueprint::macro('jsonExtra', function (): void {
            /** @var Blueprint $this */
            $this->translations();
            $this->extra();
        });

        Blueprint::macro('images', function (bool $header = false, bool $images = false): void {
            /** @var Blueprint $this */
            $this->string('image')->nullable();
            if ($header) {
                $this->string('image_header')->nullable();
            }
            if ($images) {
                $this->json('images')->nullable()->default('{}');
            }
        });
    }
}
