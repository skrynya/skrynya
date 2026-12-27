<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have run the original items migration.
        if (! Schema::hasColumn('items', 'bundle_mode')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->string('bundle_mode', 8)->nullable();
                $table->check("bundle_mode IN ('virtual','physical')", 'items_bundle_mode_check');
                $table->check("bundle_mode <> 'virtual' OR total_quantity = 0", 'items_virtual_bundle_stock_check');
                $table->check("bundle_mode <> 'physical' OR (total_quantity >= 0 AND total_quantity = trunc(total_quantity))", 'items_physical_bundle_stock_check');
            });
        }

        Schema::create('item_bundle_components', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->organizationId();
            $table->foreignId('bundle_item_id');
            $table->foreignId('component_item_id');
            $table->organizationForeign('bundle_item_id', 'items');
            $table->organizationForeign('component_item_id', 'items', 'no action');
            // Do not let a numeric(12,4) cast round invalid input before the check.
            $table->rawColumn('quantity', 'numeric');
            $table->integer('position');
            $table->timestamps();
            $table->check('quantity BETWEEN 0.0001 AND 99999999.9999 AND scale(quantity) <= 4', 'bundle_component_quantity_check');
            $table->check('bundle_item_id <> component_item_id AND position >= 0', 'bundle_component_reference_check');
            $table->unique(['bundle_item_id', 'component_item_id'], 'bundle_component_unique');
            $table->index(['component_item_id', 'organization_id'], 'bundle_component_reverse_idx');
        });
    }

    public function down(): void
    {
        // Column and CHECKs belong to items' baseline; only this table rolls back.
        DB::statement('LOCK TABLE items, item_bundle_components IN ACCESS EXCLUSIVE MODE');
        if (DB::table('items')->whereNotNull('bundle_mode')->exists() || DB::table('item_bundle_components')->exists()) {
            throw new RuntimeException('Remove configured kits before rolling back bundle recipes.');
        }
        Schema::dropIfExists('item_bundle_components');
    }
};
