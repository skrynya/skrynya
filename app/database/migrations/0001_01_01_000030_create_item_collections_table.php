<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_collections', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->string('icon')->default('disc');
            $table->string('color')->nullable();
            $table->boolean('is_active')->default(true);
            $table->images(header: true);
            $table->jsonExtra();
            $table->unique(['organization_id', 'code']);
            $table->userstamps();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_collections');
    }
};
