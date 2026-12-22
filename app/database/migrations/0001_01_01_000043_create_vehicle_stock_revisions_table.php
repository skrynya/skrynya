<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            Schema::create('vehicle_stock_revisions', function (Blueprint $table): void {
                $table->unsignedBigInteger('item_id')->primary();
                $table->organizationId();
                $table->string('revision', 32);
                $table->organizationForeign('item_id', 'items');
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement("SET LOCAL lock_timeout = '5s'");
            DB::statement('LOCK TABLE vehicle_stock_revisions IN ACCESS EXCLUSIVE MODE');

            // Dropping a live revision and later re-running up could revive an old
            // edit token even if no visible placement remains for that SKU.
            if (DB::table('vehicle_stock_revisions')->useWritePdo()->exists()) {
                throw new RuntimeException('Cannot roll back while direct vehicle stock revisions exist.');
            }

            Schema::dropIfExists('vehicle_stock_revisions');
        });
    }
};
