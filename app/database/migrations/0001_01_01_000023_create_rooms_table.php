<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureExtensionExists('pg_trgm');

        Schema::create('rooms', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('floor_id');
            $table->organizationForeign('floor_id', 'floors');
            $table->integer('room_number')->nullable();
            $table->string('url')->unique();
            $table->string('icon');
            $table->images(header: true);
            $table->string('friendly_name');
            $table->dimension();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->jsonExtra();
            $table->unique(['floor_id', 'room_number']);
            $table->userstamps();
            $table->timestamps();
            $table->index(['organization_id', 'floor_id', 'id'], 'rooms_directory_idx');
            $table->trigramIndex(['friendly_name', 'description', 'url', DB::raw('CAST(room_number AS text)'), ...SearchSelectors::translations(['friendly_name', 'name', 'description'], ['uk', 'en'])], 'rooms_search_trgm_idx');
        });

        Schema::table('rooms', function (Blueprint $table): void {
            $table->index(['organization_id', 'floor_id', 'id'], 'rooms_shared_catalog_idx')
                ->where('is_active = true');
            $table->uniqueIndex(['floor_id'], 'rooms_one_default_per_floor')->where('is_default = true');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
