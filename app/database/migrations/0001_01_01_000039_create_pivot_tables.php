<?php

use Illuminate\Database\Migrations\Migration;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_category', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('category_id');
            $table->organizationForeign('category_id', 'categories');
            $table->foreignId('brand_id');
            $table->organizationForeign('brand_id', 'brands');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['category_id', 'brand_id']);
        });

        Schema::create('item_category_pivot', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('category_id');
            $table->organizationForeign('category_id', 'categories');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->index(['category_id', 'item_id'], 'item_cat_pivot_cat_item_idx');
            $table->index(['item_id', 'category_id'], 'item_cat_pivot_item_cat_idx');
        });

        Schema::create('item_tag_pivot', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('tag_id');
            $table->organizationForeign('tag_id', 'tags');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->index(['tag_id', 'item_id'], 'item_tag_pivot_tag_item_idx');
            $table->index(['item_id', 'tag_id'], 'item_tag_pivot_item_tag_idx');
        });

        Schema::create('item_collection_pivot', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('item_collection_id');
            $table->organizationForeign('item_collection_id', 'item_collections');
            $table->integer('position')->default(0);
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['item_collection_id', 'item_id']);
        });

        Schema::create('category_custom_attribute', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('category_id');
            $table->organizationForeign('category_id', 'categories');
            $table->foreignId('custom_attribute_id');
            $table->organizationForeign('custom_attribute_id', 'custom_attributes');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['category_id', 'custom_attribute_id']);
        });

        Schema::create('tag_custom_attribute', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('tag_id');
            $table->organizationForeign('tag_id', 'tags');
            $table->foreignId('custom_attribute_id');
            $table->organizationForeign('custom_attribute_id', 'custom_attributes');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['tag_id', 'custom_attribute_id']);
        });

        Schema::create('item_type_custom_attribute', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_type_id');
            $table->organizationForeign('item_type_id', 'item_types');
            $table->foreignId('custom_attribute_id');
            $table->organizationForeign('custom_attribute_id', 'custom_attributes');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['item_type_id', 'custom_attribute_id']);
        });

        Schema::create('item_room', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('room_id');
            $table->organizationForeign('room_id', 'rooms');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->foreignId('bundle_instance_id')->nullable();
            $table->unique('bundle_instance_id', 'item_room_bundle_instance_unique');
            $table->check('bundle_instance_id IS NULL OR (quantity = 1 AND serial_number_id IS NULL)', 'item_room_bundle_unit_check');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['room_id', 'item_id', 'serial_number_id']);
            $table->index('item_id', 'item_room_item_id_idx');
        });

        Schema::table('item_room', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_room_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });

        Schema::create('item_container', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('container_id');
            $table->organizationForeign('container_id', 'containers');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->foreignId('bundle_instance_id')->nullable();
            $table->unique('bundle_instance_id', 'item_container_bundle_instance_unique');
            $table->check('bundle_instance_id IS NULL OR (quantity = 1 AND serial_number_id IS NULL)', 'item_container_bundle_unit_check');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['item_id', 'container_id', 'serial_number_id']);
            $table->index('container_id', 'item_container_container_id_idx');
        });

        Schema::table('item_container', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_container_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });

        Schema::create('item_equipment', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('equipment_id');
            $table->organizationForeign('equipment_id', 'equipments');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->foreignId('bundle_instance_id')->nullable();
            $table->unique('bundle_instance_id', 'item_equipment_bundle_instance_unique');
            $table->check('bundle_instance_id IS NULL OR (quantity = 1 AND serial_number_id IS NULL)', 'item_equipment_bundle_unit_check');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['equipment_id', 'item_id', 'serial_number_id']);
            $table->index('item_id', 'item_equipment_item_id_idx');
        });

        Schema::table('item_equipment', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_equipment_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });

        Schema::create('item_shelf', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('shelf_id');
            $table->organizationForeign('shelf_id', 'shelfs');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->foreignId('bundle_instance_id')->nullable();
            $table->unique('bundle_instance_id', 'item_shelf_bundle_instance_unique');
            $table->check('bundle_instance_id IS NULL OR (quantity = 1 AND serial_number_id IS NULL)', 'item_shelf_bundle_unit_check');
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['shelf_id', 'item_id', 'serial_number_id']);
            $table->index('item_id', 'item_shelf_item_id_idx');
        });

        Schema::table('item_shelf', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_shelf_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });

        Schema::create('item_person', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('person_id');
            $table->organizationForeign('person_id', 'persons');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['person_id', 'item_id', 'serial_number_id']);
        });

        Schema::table('item_person', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_person_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });

        Schema::create('item_vehicle', function (Blueprint $table): void {
            $table->snowflakeId();
            $table->ownership();
            $table->foreignId('item_id');
            $table->organizationForeign('item_id', 'items');
            $table->foreignId('vehicle_id');
            $table->organizationForeign('vehicle_id', 'vehicles');
            $table->foreignId('serial_number_id')->nullable();
            $table->foreign(['serial_number_id', 'item_id', 'organization_id'])
                ->references(['id', 'item_id', 'organization_id'])->on('serial_numbers')
                ->onDelete('set null (serial_number_id)');
            $table->decimal('quantity', 8, 4);
            $table->jsonExtra();
            $table->userstamps();
            $table->timestamps();
            $table->unique(['vehicle_id', 'item_id', 'serial_number_id']);

            $table->index('item_id', 'item_vehicle_vstock_item_idx');
        });

        Schema::table('item_vehicle', function (Blueprint $table): void {
            $table->index(['serial_number_id', 'item_id'], 'item_vehicle_vstock_fk_idx')
                ->where('serial_number_id IS NOT NULL');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_vehicle');
        Schema::dropIfExists('item_person');
        Schema::dropIfExists('item_shelf');
        Schema::dropIfExists('item_equipment');
        Schema::dropIfExists('item_container');
        Schema::dropIfExists('item_room');
        Schema::dropIfExists('item_type_custom_attribute');
        Schema::dropIfExists('tag_custom_attribute');
        Schema::dropIfExists('category_custom_attribute');
        Schema::dropIfExists('item_collection_pivot');
        Schema::dropIfExists('item_tag_pivot');
        Schema::dropIfExists('item_category_pivot');
        Schema::dropIfExists('brand_category');
    }
};
