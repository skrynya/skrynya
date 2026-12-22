<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_templates', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('entity_types')->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_system')->default(false)->index();
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_templates');
    }
};
