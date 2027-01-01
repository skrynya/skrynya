<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::createFunctionOrReplace(
            name: 'skrynya_color_family',
            parameters: ['color' => 'text'],
            return: 'text',
            language: 'sql:expression',
            body: trim(File::get(database_path('sql/0001_01_01_000052_create_color_family_function.sql'))),
            options: ['calledOnNull' => false, 'volatility' => 'immutable', 'parallel' => 'safe'],
        );
    }

    public function down(): void
    {
        Schema::dropFunctionIfExists('skrynya_color_family', ['text']);
    }
};
