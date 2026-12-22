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
            Schema::create('directory_photos', function (Blueprint $table): void {
                $table->snowflakeId();
                $table->ownership();
                $table->bigInteger('person_id')->nullable()->unique('directory_photos_person_id_key');
                $table->bigInteger('vehicle_id')->nullable()->unique('directory_photos_vehicle_id_key');
                $table->string('revision', 64);
                $table->text('ciphertext')->nullable();
                $table->smallInteger('width')->nullable();
                $table->smallInteger('height')->nullable();
                $table->integer('raster_bytes')->nullable();
                $table->check(
                    '(person_id IS NOT NULL AND person_id > 0 AND vehicle_id IS NULL)
                    OR (vehicle_id IS NOT NULL AND vehicle_id > 0 AND person_id IS NULL)',
                    'directory_photos_target_check',
                );
                $table->check(
                    '(ciphertext IS NULL AND width IS NULL AND height IS NULL AND raster_bytes IS NULL)
                    OR (ciphertext IS NOT NULL AND width IS NOT NULL AND height IS NOT NULL AND raster_bytes IS NOT NULL
                        AND octet_length(ciphertext) BETWEEN 1 AND 491520 AND width BETWEEN 1 AND 1024
                        AND height BETWEEN 1 AND 1024 AND raster_bytes BETWEEN 1 AND 262144)',
                    'directory_photos_payload_check',
                );
                $table->organizationForeign('person_id', 'persons');
                $table->organizationForeign('vehicle_id', 'vehicles');
            });

            Schema::table('directory_photos', function (Blueprint $table): void {
                $table->index('id', 'directory_photos_active_idx')
                    ->where('raster_bytes IS NOT NULL');
            });
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            DB::statement("SET LOCAL lock_timeout = '5s'");
            DB::statement('LOCK TABLE directory_photos IN ACCESS EXCLUSIVE MODE');
            // Dropping a clear revision would make a stale, first-create (null) CAS valid again.
            if (DB::table('directory_photos')->useWritePdo()->exists()) {
                throw new RuntimeException('Cannot roll back while private directory photo slots exist.');
            }

            Schema::dropIfExists('directory_photos');
        });
    }
};
