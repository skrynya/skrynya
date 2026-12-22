<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelfs', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('equipment_section_id');
            $table->organizationForeign('equipment_section_id', 'equipment_sections');
            $table->integer('order_position')->default(1);
            $table->dimension(thickness: true);
            $table->jsonExtra();
            $table->unique(['equipment_section_id', 'order_position']);
            $table->userstamps();
            $table->timestamps();

            $table->index(['organization_id', 'equipment_section_id', 'id'], 'shelfs_shared_catalog_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelfs');
    }
};
