<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    private const SOURCES = ['containers' => 'container_id', 'item_equipment' => 'item_equipment_id', 'item_shelf' => 'item_shelf_id'];

    public function up(): void
    {
        $token = 'gen_random_uuid()::text';

        Schema::create('layout_positions', function (Blueprint $table) use ($token): void {
            $table->snowflakeId();
            $table->ownership();
            foreach (self::SOURCES as $source => $column) {
                $table->foreignId($column)->nullable();
                $table->organizationForeign($column, $source);
                $table->unique($column, "layout_positions_{$column}_key");
            }
            $table->string('generation', 64)->default(DB::raw("($token)"));
            $table->string('revision', 64)->default(DB::raw("($token)"));
            $table->integer('x')->nullable();
            $table->integer('z')->nullable();
            $table->integer('yaw')->nullable();
            $table->integer('y_mm')->default(0);
            $table->integer('pitch')->default(0);

            $table->foreignId('item_container_id')->nullable();
            $table->organizationForeign('item_container_id', 'item_container');
            $table->unique('item_container_id', 'layout_positions_item_container_id_key');

            $table->foreignId('item_room_id')->nullable();
            $table->organizationForeign('item_room_id', 'item_room');
            $table->unique('item_room_id', 'layout_positions_item_room_id_key');
            $table->foreignId('equipment_id')->nullable();
            $table->organizationForeign('equipment_id', 'equipments');
            $table->unique('equipment_id', 'layout_positions_equipment_id_key');

            $table->check('num_nonnulls(container_id, item_equipment_id, item_shelf_id, item_container_id, item_room_id, equipment_id) = 1', 'layout_positions_check');
            $table->check(
                'num_nonnulls(x, z, yaw) = 0
                OR (num_nonnulls(x, z, yaw) = 3
                    AND x BETWEEN 0 AND 10000
                    AND z BETWEEN 0 AND 10000
                    AND yaw IN (0, 90, 180, 270))',
                'layout_positions_check1',
            );
            $table->check('y_mm BETWEEN 0 AND 10000', 'layout_positions_y_mm_check');
            $table->check('pitch IN (0, 90, 180, 270)', 'layout_positions_pitch_check');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('layout_positions');
    }
};
