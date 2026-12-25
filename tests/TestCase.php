<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function beforeRefreshingDatabase()
    {
        $connection = DB::connection();

        if (
            ! app()->environment('testing')
            || config('database.default') !== 'sqlite'
            || $connection->getDriverName() !== 'sqlite'
            || $connection->getDatabaseName() !== ':memory:'
        ) {
            throw new RuntimeException(
                'Database testing tidak aman. Gunakan SQLite :memory: '
                .'dengan APP_ENV=testing.'
            );
        }
    }
}
