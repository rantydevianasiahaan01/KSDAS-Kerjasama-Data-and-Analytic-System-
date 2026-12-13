<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mitra extends Model
{
    public const ASAL_OPTIONS = [
        'Internasional',
        'Nasional',
        'Lokal/Wilayah',
        'Lokal',
    ];

    public const BIDANG_OPTIONS = [
        'Pendidikan',
        'Industri',
        'Pemerintah',
        'Lembaga',
        'Organisasi',
        'Yayasan',
        'UMKM',
        'Lainnya',
    ];

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'mitra';

    protected $fillable = [
        'nama',
        'asal_mitra',
        'bidang_mitra',
        'alamat',
    ];

    protected $casts = [
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
    ];

    public function naskah(): HasMany
    {
        return $this->hasMany(Naskah::class, 'mitra_id');
    }
}
