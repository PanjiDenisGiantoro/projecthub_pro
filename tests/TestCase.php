<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits()
    {
        $conn = config('database.default');
        $db = (string) config("database.connections.{$conn}.database");
        $isSafeSqlite = $conn === 'sqlite' && $db === ':memory:';
        $isSafeTestingDb = str_ends_with($db, '_testing') || str_ends_with($db, '_test');

        if (! $isSafeSqlite && ! $isSafeTestingDb) {
            throw new \RuntimeException(
                "Refusing to run tests against non-testing database (connection={$conn}, database={$db}). Run `php artisan config:clear` or point DB_DATABASE to a *_testing database."
            );
        }

        return parent::setUpTraits();
    }
}
