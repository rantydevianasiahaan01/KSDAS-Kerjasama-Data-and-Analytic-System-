<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model read-only untuk PostgreSQL View `v_naskah`.
 */
class VNaskah extends Model
{
    protected $table = 'v_naskah';

    protected $primaryKey = 'id';

    public $timestamps = false;

    public $incrementing = false;

    protected $casts = [
        'tgl_mulai' => 'date:Y-m-d',
        'tgl_berakhir' => 'date:Y-m-d',
        'is_magang' => 'boolean',
        'akan_berakhir' => 'boolean',
        'is_tanpa_batas_waktu' => 'boolean',
        'is_pembelajaran_luar_kampus' => 'boolean',
        'perlu_tgl_berakhir' => 'boolean',
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
    ];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(Naskah::class, 'induk_id');
    }

    public function perpanjanganDari(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'perpanjangan_dari_id');
    }

    public function perpanjanganBerikutnya(): HasMany
    {
        return $this->hasMany(Naskah::class, 'perpanjangan_dari_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(NaskahUnit::class, 'naskah_id');
    }

    public function tridharma(): HasMany
    {
        return $this->hasMany(NaskahTridharma::class, 'naskah_id');
    }

    public function adendum(): HasMany
    {
        return $this->hasMany(Adendum::class, 'naskah_id')->orderBy('tanggal')->orderBy('id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(NaskahRiwayat::class, 'naskah_id')->orderByDesc('dibuat_pada')->orderByDesc('id');
    }
}
