<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_variant_groups', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->string('name');
            $table->userstamps();
            $table->timestamps();
            $table->index(['organization_id', 'name', 'id']);
        });
        Schema::create('item_variant_group_axes', function (Blueprint $table): void {
            $table->foreignId('variant_group_id');
            $table->foreignId('custom_attribute_id');
            $table->foreignId('organization_id');
            $table->unsignedSmallInteger('position');
            $table->primary(['variant_group_id', 'custom_attribute_id']);
            $table->organizationForeign('variant_group_id', 'item_variant_groups');
            $table->organizationForeign('custom_attribute_id', 'custom_attributes', 'no action');
            $table->index(['custom_attribute_id', 'organization_id']);
        });
        // Development databases that applied the original items migration
        // still need the columns now declared in the baseline schema.
        if (! Schema::hasColumn('items', 'variant_group_id')) {
            Schema::table('items', function (Blueprint $table): void {
                $table->foreignId('variant_group_id')->nullable();
                $table->char('variant_signature', 64)->nullable();
                $table->check('(variant_group_id IS NULL) = (variant_signature IS NULL)', 'items_variant_membership_check');
                $table->unique(['variant_group_id', 'variant_signature'], 'items_variant_combination_unique');
            });
        }
        Schema::table('items', function (Blueprint $table): void {
            $table->organizationForeign('variant_group_id', 'item_variant_groups', 'no action');
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            // Detaching all members first prevents dangling group IDs after rollback.
            // The baseline owns the columns and their check/unique constraints.
            Schema::table('items', function (Blueprint $table): void {
                $table->dropForeign(['variant_group_id', 'organization_id']);
            });
            if (DB::table('items')->whereNotNull('variant_group_id')->exists()) {
                throw new RuntimeException('Detach all item variants before rolling back variant families.');
            }
            Schema::dropIfExists('item_variant_group_axes');
            Schema::dropIfExists('item_variant_groups');
        });
    }
};
