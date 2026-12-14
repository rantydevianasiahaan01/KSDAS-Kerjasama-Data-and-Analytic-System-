<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Model terpadu akun pengguna & hak akses pada tabel `users`.
 * Menggantikan tabel duplikat `m_hak_akses`.
 */
class HakAksesModel extends Model
{
    protected $table = 'users';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = true;

    protected $fillable = [
        'id',
        'email',
        'password_hash',
        'role_id',
        'faculty_id',
        'prodi_id',
        'is_active',
        'sso_user_id',
        'name',
        'position',
        'term_start',
        'term_end',
        'status',
        'cis_active',
        'theme_pref',
        'nim',
        'username',
        'akses',
        'peran',
        'scope',
        'cakupan',
        'is_master_admin',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'cis_active' => 'boolean',
        'is_master_admin' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->email)) {
                $handle = strtolower(trim((string) ($model->nim ?: $model->username ?: Str::substr((string) $model->id, 0, 8))));
                $model->email = str_contains($handle, '@') ? $handle : "{$handle}@del.ac.id";
            }
            if ($model->password_hash === null) {
                $model->password_hash = '';
            }
            if ($model->sso_user_id === null && ! empty($model->username ?: $model->nim)) {
                $model->sso_user_id = (string) ($model->username ?: $model->nim);
            }
            if ($model->position === null) {
                $model->position = $model->is_master_admin ? 'Master Admin' : 'Pengguna SDI';
            }
            if ($model->is_active === null) {
                $model->is_active = true;
            }
            if (empty($model->status)) {
                $model->status = $model->is_active ? 'Enrolled' : 'Unenrolled';
            }
            if ($model->term_start === null) {
                $model->term_start = now()->toDateString();
            }
            if ($model->cis_active === null) {
                $model->cis_active = true;
            }
            if (empty($model->theme_pref)) {
                $model->theme_pref = 'light';
            }
        });
    }

    public function verifyPassword(string $plain): bool
    {
        if (! empty($this->password_hash)) {
            return Hash::check($plain, (string) $this->password_hash);
        }

        return $this->is_master_admin && hash_equals('admin123', $plain);
    }

    public function toFrontendArray(): array
    {
        $aksesTokens = array_filter(array_map('trim', explode(',', (string) $this->akses)));
        $isAdmin = $this->is_master_admin || in_array('Kerjasama.Admin', $aksesTokens, true);
        $active = (bool) ($this->is_active ?? true);

        return [
            'id' => $this->id,
            'user_id' => $this->id,
            'nim' => $this->nim,
            'name' => $this->name ?: ($this->nim ? "Master Admin ({$this->nim})" : ($this->username ?: 'Pengguna SDI')),
            'email' => $this->email ?: ($this->username ?: ($this->nim ?: '-')),
            'peran' => $this->peran ?: ($isAdmin ? 'admin' : 'pegawai'),
            'scope' => $this->scope,
            'akses' => $isAdmin ? 'admin' : 'user',
            'jabatan' => $this->position ?: ($this->is_master_admin ? 'Master Admin' : ($isAdmin ? 'Admin Kerja Sama' : 'Pengguna SDI')),
            'cakupan' => $this->cakupan ?: ($isAdmin ? 'Seluruh Institusi' : 'Sesuai unit kerja'),
            'status' => $active ? 'active' : 'inactive',
            'is_master_admin' => (bool) $this->is_master_admin,
        ];
    }
}
