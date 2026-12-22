<?php

use Illuminate\Database\Migrations\Migration;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->string('parent_type')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->ownership();
            $table->string('code');
            $table->string('container_type')->default('box');
            $table->foreignId('container_type_id')->nullable();
            $table->organizationForeign('container_type_id', 'container_types', 'set null (container_type_id)');
            $table->string('friendly_name');
            $table->integer('order_number')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unique(['organization_id', 'code']);
            $table->dimension();
            $table->images(header: true, images: true);
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->foreignId('parent_container_id')
                ->nullable();
            $table->index('parent_container_id', 'containers_nesting_parent_idx');
        });

        Schema::table('containers', function (Blueprint $table): void {
            $table->organizationForeign('parent_container_id', 'containers');
        });

        Schema::table('containers', function (Blueprint $table): void {
            $table->index(['organization_id', 'parent_type', 'parent_id', 'id'], 'containers_shared_parent_idx')
                ->where('parent_container_id IS NULL AND is_active = true');
        });
        Schema::table('containers', function (Blueprint $table): void {
            $table->index(['organization_id', 'parent_container_id', 'id'], 'containers_shared_nested_idx')
                ->where('parent_container_id IS NOT NULL AND is_active = true');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
