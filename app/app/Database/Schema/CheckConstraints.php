<?php

namespace App\Database\Schema;

use Illuminate\Support\Fluent;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Schema\Grammars\Grammar;

final class CheckConstraints
{
    public static function register(): void
    {
        // Expressions are trusted, static SQL predicates defined in migrations.
        Blueprint::macro('check', function (string $expression, string $name): void {
            /** @var Blueprint $this */
            $this->addCommand('check', ['expression' => $expression, 'constraint' => $name]);
        });

        Blueprint::macro('dropCheck', function (string $name): void {
            /** @var Blueprint $this */
            $this->addCommand('dropCheck', ['constraint' => $name]);
        });

        Grammar::macro('compileCheck', function (Blueprint $blueprint, Fluent $command): string {
            /** @var Grammar $this */
            return sprintf(
                'ALTER TABLE %s ADD CONSTRAINT %s CHECK (%s)',
                $this->wrapTable($blueprint->getTable()),
                $this->wrap($command->get('constraint')),
                $command->get('expression'),
            );
        });

        Grammar::macro('compileDropCheck', function (Blueprint $blueprint, Fluent $command): string {
            /** @var Grammar $this */
            return sprintf(
                'ALTER TABLE %s DROP CONSTRAINT %s',
                $this->wrapTable($blueprint->getTable()),
                $this->wrap($command->get('constraint')),
            );
        });
    }
}
