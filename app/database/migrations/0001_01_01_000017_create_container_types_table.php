<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('container_types', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->string('icon')->default('box');
            $table->string('color', 20)->default('#64748b');
            $table->jsonExtra();
            $table->userstamps();
            $table->unique(['organization_id', 'name', 'code']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('container_types');
    }
};
