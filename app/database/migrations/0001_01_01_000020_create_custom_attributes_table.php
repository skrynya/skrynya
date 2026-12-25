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

        Schema::create('custom_attributes', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('code');
            $table->string('type');
            $table->json('item_types')->nullable();
            $table->foreignId('unit_of_measurement_id')
                ->nullable()
                ->constrained('unit_of_measurements')
                ->nullOnDelete();
            $table->json('options')->nullable();
            $table->string('default_value')->nullable();
            $table->string('icon')->default('sliders-horizontal');
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(true);
            $table->boolean('is_searchable')->default(true);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->jsonExtra();
            $table->unique(['organization_id', 'code']);
            $table->userstamps();
            $table->timestamps();
            $table->index(['organization_id', 'sort_order', 'id'], 'custom_attributes_org_order_idx');
            $table->trigramIndex(['name', 'code', 'description', ...SearchSelectors::translations(['name', 'description'], ['uk', 'en'])], 'custom_attributes_search_trgm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_attributes');
    }
};
