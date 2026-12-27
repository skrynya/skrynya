<?php

use Illuminate\Database\Migrations\Migration;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serial_numbers', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('serial_number');
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->string('location_type')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $table->string('status')->default('available');
            $table->foreignId('bundle_instance_id')->nullable();
            $table->check("(status = 'bundled') = (bundle_instance_id IS NOT NULL) AND (bundle_instance_id IS NULL OR (location_type IS NULL AND location_id IS NULL))", 'serial_bundle_instance_state_check');
            $table->index('bundle_instance_id', 'serial_bundle_instance_idx');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['organization_id', 'serial_number']);
            $table->index(['location_type', 'location_id']);
            $table->index('status');

            $table->unique(['id', 'item_id', 'organization_id'], 'serial_numbers_person_owner_key_idx');
            $table->index('item_id', 'serial_numbers_vstock_item_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serial_numbers');
    }
};
