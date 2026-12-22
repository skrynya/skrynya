<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serial_number_person_ownerships', function (Blueprint $table): void {
            $table->unsignedBigInteger('serial_number_id')->primary();
            $table->bigInteger('item_id');
            $table->bigInteger('organization_id');
            $table->bigInteger('person_id')->nullable();
            $table->string('state_nonce', 32);
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'], 'serial_number_person_ownerships_serial_fk')
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')->cascadeOnDelete();
            $table->foreign(['item_id', 'organization_id'], 'serial_number_person_ownerships_item_fk')
                ->references(['id', 'organization_id'])->on('items')->cascadeOnDelete();
            $table->foreign(['person_id', 'organization_id'], 'serial_number_person_ownerships_person_fk')
                ->references(['id', 'organization_id'])->on('persons')->noActionOnDelete();
            $table->index(['item_id', 'organization_id', 'serial_number_id'], 'serial_number_person_ownerships_item_idx');
        });

        Schema::table('serial_number_person_ownerships', function (Blueprint $table): void {
            $table->index(['person_id', 'organization_id', 'serial_number_id'], 'serial_number_person_ownerships_person_idx')
                ->where('person_id IS NOT NULL');
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement("SET LOCAL lock_timeout = '5s'");
            DB::statement('LOCK TABLE serial_number_person_ownerships IN ACCESS EXCLUSIVE MODE');

            if (DB::table('serial_number_person_ownerships')->useWritePdo()->whereNotNull('person_id')->exists()) {
                throw new RuntimeException('Cannot roll back while any serial number has an assigned owner.');
            }

            Schema::dropIfExists('serial_number_person_ownerships');
        });
    }
};
