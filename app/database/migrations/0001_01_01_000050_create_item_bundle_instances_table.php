<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    private const PLACEMENTS = ['item_room', 'item_container', 'item_equipment', 'item_shelf'];

    public function up(): void
    {
        Schema::create('item_bundle_instances', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('bundle_item_id');
            $table->organizationForeign('bundle_item_id', 'items', 'no action');
            $table->unique(['id', 'bundle_item_id', 'organization_id'], 'bundle_instance_item_key');
            $table->index(['bundle_item_id', 'organization_id'], 'bundle_instance_bundle_idx');
            $table->timestamps();
        });

        // Baseline columns already exist on newly initialized databases.
        if (! Schema::hasColumn('serial_numbers', 'bundle_instance_id')) {
            Schema::table('serial_numbers', function (Blueprint $table): void {
                $table->foreignId('bundle_instance_id')->nullable();
                $table->check("(status = 'bundled') = (bundle_instance_id IS NOT NULL) AND (bundle_instance_id IS NULL OR (location_type IS NULL AND location_id IS NULL))", 'serial_bundle_instance_state_check');
                $table->index('bundle_instance_id', 'serial_bundle_instance_idx');
            });
        }
        foreach (self::PLACEMENTS as $placement) {
            if (! Schema::hasColumn($placement, 'bundle_instance_id')) {
                Schema::table($placement, function (Blueprint $table) use ($placement): void {
                    $table->foreignId('bundle_instance_id')->nullable();
                    $table->unique('bundle_instance_id', $placement.'_bundle_instance_unique');
                    $table->check('bundle_instance_id IS NULL OR (quantity = 1 AND serial_number_id IS NULL)', $placement.'_bundle_unit_check');
                });
            }
        }

        Schema::table('serial_numbers', function (Blueprint $table): void {
            $table->foreign(['bundle_instance_id', 'organization_id'], 'serial_bundle_instance_fk')
                ->references(['id', 'organization_id'])->on('item_bundle_instances')->noActionOnDelete();
        });
        foreach (self::PLACEMENTS as $placement) {
            Schema::table($placement, function (Blueprint $table) use ($placement): void {
                $table->foreign(['bundle_instance_id', 'item_id', 'organization_id'], $placement.'_bundle_instance_fk')
                    ->references(['id', 'bundle_item_id', 'organization_id'])->on('item_bundle_instances')->noActionOnDelete();
            });
        }
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE serial_numbers, item_room, item_container, item_equipment, item_shelf, item_bundle_instances IN ACCESS EXCLUSIVE MODE');
        if (DB::table('item_bundle_instances')->exists()) {
            throw new RuntimeException('Disassemble serialized kits before rolling back their instance records.');
        }
        Schema::table('serial_numbers', fn (Blueprint $table) => $table->dropForeign('serial_bundle_instance_fk'));
        foreach (self::PLACEMENTS as $placement) {
            Schema::table($placement, fn (Blueprint $table) => $table->dropForeign($placement.'_bundle_instance_fk'));
        }
        Schema::dropIfExists('item_bundle_instances');
    }
};
