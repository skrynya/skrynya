<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

it('creates and drops named PostgreSQL check constraints', function (): void {
    Schema::create('schema_check_examples', function (Blueprint $table): void {
        $table->integer('value');
        $table->check('value >= 0', 'schema_check_examples_nonnegative');
    });

    DB::table('schema_check_examples')->insert(['value' => 0]);

    // A savepoint preserves the surrounding RefreshDatabase transaction.
    expect(fn () => DB::transaction(fn () => DB::table('schema_check_examples')->insert(['value' => -1])))
        ->toThrow(QueryException::class, 'schema_check_examples_nonnegative');

    Schema::table('schema_check_examples', function (Blueprint $table): void {
        $table->dropCheck('schema_check_examples_nonnegative');
    });

    DB::table('schema_check_examples')->insert(['value' => -1]);
    expect(DB::table('schema_check_examples')->count())->toBe(2);
});
