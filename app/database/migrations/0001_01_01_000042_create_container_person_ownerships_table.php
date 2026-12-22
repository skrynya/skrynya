<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            Schema::create('container_person_ownerships', function (Blueprint $table): void {
                $table->snowflakeId();
                $table->check('id = container_id', 'container_person_ownerships_link_id_check');
                $table->bigInteger('container_id')->unique('container_person_ownerships_container_id_key');
                $table->bigInteger('person_id')->nullable();
                $table->bigInteger('organization_id');
                $table->string('state_nonce', 32);
                $table->foreign(['container_id', 'organization_id'], 'container_person_ownerships_container_fk')
                    ->references(['id', 'organization_id'])->on('containers')->cascadeOnDelete();
                $table->foreign(['person_id', 'organization_id'], 'container_person_ownerships_person_fk')
                    ->references(['id', 'organization_id'])->on('persons')->noActionOnDelete();
                $table->index(['organization_id', 'person_id', 'container_id'], 'container_person_ownerships_person_idx');
            });

            Schema::table('container_person_ownerships', function (Blueprint $table): void {
                $table->index('container_id', 'container_ownerships_active_idx')
                    ->where('person_id IS NOT NULL');
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement("SET LOCAL lock_timeout = '5s'");
            DB::statement('LOCK TABLE container_person_ownerships IN ACCESS EXCLUSIVE MODE');

            // Cleared links carry only revision state, not an ownership.
            if (DB::table('container_person_ownerships')->useWritePdo()->whereNotNull('person_id')->exists()) {
                throw new RuntimeException('Cannot roll back while any container has an assigned owner.');
            }

            Schema::dropIfExists('container_person_ownerships');
        });
    }
};
