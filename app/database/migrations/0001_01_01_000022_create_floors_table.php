<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureExtensionExists('pg_trgm');

        Schema::create('floors', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('location_id');
            $table->organizationForeign('location_id', 'locations');
            $table->images(header: true);
            $table->integer('floor_number');
            $table->unique(['location_id', 'floor_number']);
            $table->userstamps();
            $table->timestamps();
            $table->string('display_label', 100)->nullable();
            $table->translations();

            $table->index(['organization_id', 'location_id', 'id'], 'floors_shared_catalog_idx');
            $table->trigramIndex([
                'display_label', DB::raw('CAST(floor_number AS text)'),
                ...SearchSelectors::translations(['display_label'], ['uk', 'en']),
            ], 'floors_search_trgm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('floors');
    }
};
