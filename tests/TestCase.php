<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Dipanggil RefreshDatabase sebelum mengosongkan database. Mencegah tes
     * menghapus database pengembangan bila konfigurasi ter-cache atau salah.
     */
    protected function beforeRefreshingDatabase()
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Tes dihentikan: database \"{$database}\" bukan database tes (harus berakhiran _test). Jalankan php artisan config:clear.");
        }
    }
}
