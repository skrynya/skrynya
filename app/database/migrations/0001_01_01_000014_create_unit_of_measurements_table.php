<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_of_measurements', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->string('unit_type');
            $table->foreignId('unit_of_measurement_type_id')
                ->nullable()
                ->constrained('unit_of_measurement_types')
                ->nullOnDelete();
            $table->string('name')->unique();
            $table->string('short_name', 50)->nullable();
            $table->string('icon', 100)->nullable();
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_of_measurements');
    }
};
