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

        if ($dbName === 'sistem_informasi_tkit') {
            throw new RuntimeException(
                'PROTEKSI DATA SEKOLAH: Automated test dilarang berjalan pada database operasional (sistem_informasi_tkit)!'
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
