<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_types', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->string('icon')->default('archive');
            $table->string('color', 20)->default('#64748b');
            $table->jsonExtra();
            $table->unique(['organization_id', 'name']);
            $table->unique(['organization_id', 'code']);
            $table->userstamps();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_types');
    }
};
