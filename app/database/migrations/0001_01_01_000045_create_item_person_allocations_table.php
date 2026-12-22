<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep NUMERIC unscaled so CHECK rejects fractional allocations before coercion.
        Schema::create('item_person_allocations', function (Blueprint $table): void {
            $table->bigInteger('item_id');
            $table->bigInteger('person_id');
            $table->bigInteger('organization_id');
            $table->rawColumn('quantity_units', 'numeric');
            $table->check('scale(quantity_units) = 0 AND quantity_units BETWEEN 1 AND 999999999999', 'item_person_allocations_quantity_check');
            $table->primary(['item_id', 'person_id']);
            $table->foreign(['item_id', 'organization_id'], 'item_person_allocations_item_fk')
                ->references(['id', 'organization_id'])->on('items')->cascadeOnDelete();
            $table->foreign(['person_id', 'organization_id'], 'item_person_allocations_person_fk')
                ->references(['id', 'organization_id'])->on('persons')->noActionOnDelete();
            $table->index(['person_id', 'organization_id', 'item_id'], 'item_person_allocations_person_idx');
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement("SET LOCAL lock_timeout = '5s'");
            DB::statement('LOCK TABLE item_person_allocations IN ACCESS EXCLUSIVE MODE');

            if (DB::table('item_person_allocations')->useWritePdo()->exists()) {
                throw new RuntimeException('Cannot roll back while any item has an assigned owner.');
            }

            Schema::dropIfExists('item_person_allocations');
        });
    }
};
