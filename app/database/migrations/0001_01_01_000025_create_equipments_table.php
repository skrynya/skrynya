<?php

use Illuminate\Database\Migrations\Migration;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipments', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('code');
            $table->string('type');
            $table->foreignId('equipment_type_id')->nullable();
            $table->organizationForeign('equipment_type_id', 'equipment_types', 'set null (equipment_type_id)');
            $table->enum('order_type', ['top_to_bottom', 'bottom_to_top'])->default('top_to_bottom');
            $table->string('friendly_name');
            $table->string('icon')->default('archive');
            $table->dimension(thickness: true);
            $table->images(header: true, images: true);
            $table->string('parent_type');
            $table->unsignedBigInteger('parent_id');
            $table->jsonExtra();
            $table->unique(['organization_id', 'code']);
            $table->userstamps();
            $table->timestamps();
            $table->index(['organization_id', 'parent_type', 'parent_id']);
        });

        Schema::table('equipments', function (Blueprint $table): void {
            $table->index(['organization_id', 'parent_type', 'parent_id', 'id'], 'equipments_shared_catalog_idx')
                ->where("type = 'cabinet'");
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
