<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_restore_state', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('epoch', 36)->nullable();
        });
        DB::table('backup_restore_state')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_restore_state');
    }
};
