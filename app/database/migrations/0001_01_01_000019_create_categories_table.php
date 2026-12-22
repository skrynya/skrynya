<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->string('icon');
            $table->images();
            $table->jsonExtra();
            $table->unique(['organization_id', 'name']);
            $table->userstamps();
            $table->timestamps();
            $table->foreignId('parent_id')
                ->nullable();
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->organizationForeign('parent_id', 'categories');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
