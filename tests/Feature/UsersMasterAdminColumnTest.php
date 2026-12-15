<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersMasterAdminColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_has_account_columns(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'nim'));
        $this->assertTrue(Schema::hasColumn('users', 'username'));
        $this->assertTrue(Schema::hasColumn('users', 'akses'));
        $this->assertTrue(Schema::hasColumn('users', 'peran'));
        $this->assertTrue(Schema::hasColumn('users', 'scope'));
        $this->assertTrue(Schema::hasColumn('users', 'cakupan'));
        $this->assertTrue(Schema::hasColumn('users', 'is_master_admin'));
        $this->assertTrue(Schema::hasColumn('users', 'updated_at'));

        $id = '00000000-0000-0000-0000-000000000099';
        DB::table('users')->insert([
            'id' => $id,
            'email' => 'master-admin-column@test.local',
            'password_hash' => '',
            'is_active' => true,
            'created_at' => now(),
        ]);

        $this->assertFalse((bool) DB::table('users')->where('id', $id)->value('is_master_admin'));
        $this->assertNotNull(DB::table('users')->where('id', $id)->value('updated_at'));
    }
}
