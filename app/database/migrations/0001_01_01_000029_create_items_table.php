<?php

use Illuminate\Database\Migrations\Migration;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_type_id')->nullable();
            $table->organizationForeign('item_type_id', 'item_types', 'set null (item_type_id)');
            $table->foreignId('variant_group_id')->nullable();
            $table->char('variant_signature', 64)->nullable();
            $table->check('(variant_group_id IS NULL) = (variant_signature IS NULL)', 'items_variant_membership_check');
            $table->unique(['variant_group_id', 'variant_signature'], 'items_variant_combination_unique');
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->gtin('ean');
            $table->images(header: true, images: true);
            $table->foreignId('unit_of_measurement_id')
                ->nullable()
                ->constrained('unit_of_measurements')
                ->nullOnDelete();
            $table->decimal('total_quantity', 12, 4)->default(0);
            $table->string('bundle_mode', 8)->nullable();
            $table->check("bundle_mode IN ('virtual','physical')", 'items_bundle_mode_check');
            $table->check("bundle_mode <> 'virtual' OR total_quantity = 0", 'items_virtual_bundle_stock_check');
            $table->check("bundle_mode <> 'physical' OR (total_quantity >= 0 AND total_quantity = trunc(total_quantity))", 'items_physical_bundle_stock_check');
            $table->foreignId('brand_id')->nullable();
            $table->organizationForeign('brand_id', 'brands', 'set null (brand_id)');
            $table->foreignId('country_id')
                ->nullable()
                ->constrained('countries')
                ->nullOnDelete();
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->index(['organization_id', 'created_at'], 'items_org_created_at_idx');
            $table->index(['organization_id', 'name'], 'items_org_name_idx');
            $table->index(['organization_id', 'total_quantity'], 'items_org_quantity_idx');
            $table->index(['organization_id', 'item_type_id'], 'items_org_item_type_idx');
            $table->index(['organization_id', 'brand_id'], 'items_org_brand_idx');
            $table->index(['organization_id', 'unit_of_measurement_id'], 'items_org_uom_idx');
            $table->index(['organization_id', 'country_id'], 'items_org_country_idx');
            $table->index(['organization_id', 'ean'], 'items_org_ean_idx');
            $table->trigramIndex(['name', 'description', 'ean', ...SearchSelectors::translations(['name', 'description'], ['uk', 'en'])], 'items_search_trgm_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
