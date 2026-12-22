<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('icon_categories', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->string('name')->unique();
            $table->jsonExtra();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('icon_categories');
    }
};
