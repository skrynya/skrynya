<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowed_media_objects', function (Blueprint $table): void {
            $table->char('storage_binding', 64);
            $table->char('bucket_hash', 64);
            $table->char('object_hash', 64)->index();
            $table->text('object_key');
            $table->primary(['storage_binding', 'object_hash']);
        });
    }

    public function down(): void
    {
        if (DB::table('borrowed_media_objects')->useWritePdo()->exists()) {
            throw new RuntimeException('Cannot remove protections for borrowed media.');
        }
        Schema::dropIfExists('borrowed_media_objects');
    }
};
