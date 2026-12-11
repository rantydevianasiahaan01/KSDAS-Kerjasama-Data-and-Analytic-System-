<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat Edit (koreksi data) naskah. `perubahan`: [{ field, label, lama, baru }, ...].
 */
class NaskahRiwayat extends Model
{
    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $table = 'naskah_riwayat';

    protected $fillable = [
        'naskah_id',
        'aksi',
        'ringkasan',
        'perubahan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'perubahan' => 'array',
        'dibuat_pada' => 'datetime',
    ];

    public function naskah(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'naskah_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
