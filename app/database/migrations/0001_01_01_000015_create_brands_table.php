<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('color', 7)->default('#666666');
            $table->string('icon')->default('award');
            $table->images();
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['organization_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
