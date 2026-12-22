<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->foreignId('brand_id')->nullable();
            $table->organizationForeign('brand_id', 'brands', 'set null (brand_id)');
            $table->string('vin_number')->nullable();
            $table->string('icon');
            $table->images(header: true, images: true);
            $table->jsonExtra();
            $table->unique(['organization_id', 'vin_number']);
            $table->userstamps();
            $table->timestamps();
            $table->foreignId('room_id')->nullable()->index();
            $table->organizationForeign('room_id', 'rooms', 'no action');
            $table->foreignId('owner_person_id')->nullable()->index();
            $table->organizationForeign('owner_person_id', 'persons', 'no action');
            $table->uuid('parking_revision')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
