<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
