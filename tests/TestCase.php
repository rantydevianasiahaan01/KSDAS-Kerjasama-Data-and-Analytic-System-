<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Nama database uji per worktree (audit N36): isi DB_TEST_DATABASE di shell atau di .env worktree itu,
     * mis. itdel_kerjasama_docker_testing, agar dua sesi tes di laptop yang sama tidak saling menghapus tabel.
     * Kosong = tetap memakai DB_DATABASE dari phpunit.xml (itdel_kerjasama_testing).
     *
     * Dipasang di sini, sebelum tes paralel Laravel menambahkan akhiran _test_<n>. Nama akhirnya tetap
     * diperiksa ensureTestDatabase(), jadi database pengembangan tidak bisa dipilih lewat variabel ini.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $database = self::worktreeDatabase(Env::get('DB_TEST_DATABASE'));
        if ($database !== null) {
            $app['config']->set('database.connections.'.$app['config']->get('database.default').'.database', $database);
            $app['db']->purge();
        }

        return $app;
    }

    /** Nilai DB_TEST_DATABASE yang dipakai, atau null bila tidak diisi. */
    public static function worktreeDatabase(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Mencegah tes menghapus database pengembangan bila konfigurasi ter-cache atau salah.
     *
     * Pemeriksaan ada di sini, bukan di beforeRefreshingDatabase(): trait RefreshDatabase membawa
     * method kosong bernama sama, dan method trait di kelas anak mengalahkan method kelas induk.
     * setUpTraits() berjalan sebelum RefreshDatabase mengosongkan database.
     */
    protected function setUpTraits()
    {
        self::ensureTestDatabase((string) config('database.connections.'.config('database.default').'.database'));

        return parent::setUpTraits();
    }

    /** Nama yang diterima: ..._test atau ..._testing, boleh diikuti _test_<n> (tes paralel Laravel). */
    public static function ensureTestDatabase(string $database): void
    {
        if (preg_match('/_test(ing)?(_test_\d+)?$/D', $database) !== 1) {
            throw new RuntimeException("Tes dihentikan: database \"{$database}\" bukan database tes (harus berakhiran _test atau _testing). Jalankan php artisan config:clear.");
        }
    }
}
