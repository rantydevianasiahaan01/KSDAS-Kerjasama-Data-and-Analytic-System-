<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

/** Guard di Tests\TestCase: tes tidak boleh berjalan di luar database tes. */
class TestDatabaseGuardTest extends TestCase
{
    #[DataProvider('databaseTes')]
    public function test_database_tes_diterima(string $database): void
    {
        TestCase::ensureTestDatabase($database);
        $this->addToAssertionCount(1);
    }

    /** @return list<array{string}> */
    public static function databaseTes(): array
    {
        return [['itdel_kerjasama_test'], ['itdel_kerjasama_testing'], ['itdel_kerjasama_testing_test_2'], ['itdel_kerjasama_docker_testing']];
    }

    #[DataProvider('bukanDatabaseTes')]
    public function test_database_lain_dihentikan(string $database): void
    {
        config(['database.connections.'.config('database.default').'.database' => $database]);

        // Kelas ini tidak memakai RefreshDatabase, jadi tidak ada database yang disentuh.
        $this->expectException(RuntimeException::class);
        $this->setUpTraits();
    }

    /** @return list<array{string}> */
    public static function bukanDatabaseTes(): array
    {
        return [['itdel_kerjasama'], [''], ['testing_itdel'], ['itdel_kerjasama_test_backup']];
    }

    /** Audit N36: DB_TEST_DATABASE memilih database uji per worktree; kosong = nilai phpunit.xml. */
    public function test_nama_database_uji_per_worktree(): void
    {
        $this->assertNull(TestCase::worktreeDatabase(null));
        $this->assertNull(TestCase::worktreeDatabase(''));
        $this->assertNull(TestCase::worktreeDatabase('   '));
        $this->assertSame('itdel_kerjasama_docker_testing', TestCase::worktreeDatabase(' itdel_kerjasama_docker_testing '));
    }

    /** DB_TEST_DATABASE yang menunjuk database pengembangan tetap dihentikan guard. */
    public function test_nama_database_worktree_tetap_diperiksa_guard(): void
    {
        $this->expectException(RuntimeException::class);
        TestCase::ensureTestDatabase((string) TestCase::worktreeDatabase('itdel_kerjasama'));
    }

    /** Penyebab guard lama tidak pernah aktif: method kosong milik trait menimpanya. */
    public function test_guard_tidak_tertimpa_trait_refresh_database(): void
    {
        $contoh = new class('contoh') extends TestCase
        {
            use RefreshDatabase;
        };

        $this->assertSame(TestCase::class, (new ReflectionMethod($contoh, 'setUpTraits'))->getDeclaringClass()->getName());
    }
}
