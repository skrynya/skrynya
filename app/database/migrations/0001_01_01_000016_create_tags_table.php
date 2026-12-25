<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureExtensionExists('pg_trgm');

        Schema::create('tags', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('color', 7)->default('#666666');
            $table->string('icon')->default('tag');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
            $table->trigramIndex(['name', ...SearchSelectors::translations(['name'], ['uk', 'en'])], 'tags_search_trgm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
