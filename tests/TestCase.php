<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pastikan pengujian otomatis tidak pernah menyentuh database operasional sekolah.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits()
    {
        $defaultConn = (string) config('database.default');
        $dbName = (string) config("database.connections.{$defaultConn}.database");

        if (
            in_array($dbName, ['sistem_informasi_tkit', 'sistem_informasi_tkit_production'], true)
            || ($dbName !== ':memory:' && !str_ends_with($dbName, '_testing') && !str_ends_with($dbName, '_test'))
        ) {
            throw new RuntimeException(
                'PROTEKSI DATA SEKOLAH: Automated test dilarang berjalan pada database operasional atau produksi (' . $dbName . ')!'
            );
        }

        return parent::setUpTraits();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        gc_collect_cycles();
    }
}
