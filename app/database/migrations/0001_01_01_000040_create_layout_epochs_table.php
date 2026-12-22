<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $token = 'gen_random_uuid()::text';

        Schema::create('layout_epochs', function (Blueprint $table) use ($token): void {
            $table->integer('id')->primary();
            $table->check('id = 1', 'layout_epochs_id_check');
            $table->string('epoch', 64)->default(DB::raw("($token)"));
        });

        DB::table('layout_epochs')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('layout_epochs');
    }
};
