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

        Schema::create('locations', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('code');
            $table->enum('type', ['internal', 'external']);
            $table->string('icon');
            $table->images(header: true);
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->jsonExtra();
            $table->unique(['organization_id', 'code']);
            $table->unique(['organization_id', 'name']);
            $table->userstamps();
            $table->timestamps();

            // Every OR branch of the Scout substring search has an indexed expression.
            $table->trigramIndex([
                'name', 'code', 'location', 'description',
                ...SearchSelectors::translations(['name', 'description'], ['uk', 'en']),
            ], 'locations_search_trgm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
