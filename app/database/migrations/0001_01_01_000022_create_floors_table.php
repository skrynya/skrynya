<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('floors', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('location_id');
            $table->organizationForeign('location_id', 'locations');
            $table->images(header: true);
            $table->integer('floor_number');
            $table->unique(['location_id', 'floor_number']);
            $table->userstamps();
            $table->timestamps();
            $table->string('display_label', 100)->nullable();

            $table->index(['organization_id', 'location_id', 'id'], 'floors_shared_catalog_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('floors');
    }
};
