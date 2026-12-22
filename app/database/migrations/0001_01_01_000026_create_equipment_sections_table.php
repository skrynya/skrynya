<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_sections', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('equipment_id');
            $table->organizationForeign('equipment_id', 'equipments');
            $table->string('section');
            $table->string('friendly_name')->nullable();
            $table->dimension(thickness: true);
            $table->jsonExtra();
            $table->unique(['equipment_id', 'section']);
            $table->userstamps();
            $table->timestamps();

            $table->index(['organization_id', 'equipment_id', 'id'], 'equipment_sections_shared_catalog_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_sections');
    }
};
