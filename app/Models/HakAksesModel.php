<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class HakAksesModel extends Model
{
    protected $table = 'm_hak_akses';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'user_id',
        'nim',
        'username',
        'name',
        'email',
        'password',
        'akses',
        'peran',
        'scope',
        'jabatan',
        'cakupan',
        'status',
        'is_master_admin',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_master_admin' => 'boolean',
    ];

    public function verifyPassword(string $plain): bool
    {
        if (! empty($this->password)) {
            return Hash::check($plain, (string) $this->password);
        }

        return $this->is_master_admin && hash_equals('admin123', $plain);
    }

    public $timestamps = true;

    public function toFrontendArray(): array
    {
        $aksesTokens = array_filter(array_map('trim', explode(',', (string) $this->akses)));
        $isAdmin = $this->is_master_admin || in_array('Kerjasama.Admin', $aksesTokens, true);

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nim' => $this->nim,
            'name' => $this->name ?: ($this->nim ? "Master Admin ({$this->nim})" : ($this->username ?: 'Pengguna SDI')),
            'email' => $this->email ?: ($this->username ?: ($this->nim ?: '-')),
            'peran' => $this->peran ?: ($isAdmin ? 'admin' : 'pegawai'),
            'scope' => $this->scope,
            'akses' => $isAdmin ? 'admin' : 'user',
            'jabatan' => $this->jabatan ?: ($this->is_master_admin ? 'Master Admin' : ($isAdmin ? 'Admin Kerja Sama' : 'Pengguna SDI')),
            'cakupan' => $this->cakupan ?: ($isAdmin ? 'Seluruh Institusi' : 'Sesuai unit kerja'),
            'status' => $this->status ?: 'active',
            'is_master_admin' => (bool) $this->is_master_admin,
        ];
    }
}
