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

        Schema::create('categories', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('icon')->default('folder');
            $table->images();
            $table->jsonExtra();
            $table->unique(['organization_id', 'name']);
            $table->userstamps();
            $table->timestamps();
            $table->foreignId('parent_id')->nullable();
            $table->index(['parent_id', 'organization_id']);
            $table->trigramIndex(['name', ...SearchSelectors::translations(['name'], ['uk', 'en'])], 'categories_search_trgm_idx');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->organizationForeign('parent_id', 'categories');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
