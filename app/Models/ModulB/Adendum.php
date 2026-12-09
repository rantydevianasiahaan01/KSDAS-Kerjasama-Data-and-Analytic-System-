<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Adendum extends Model
{
    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $table = 'adendum';

    protected $fillable = [
        'naskah_id',
        'nomor',
        'tanggal',
        'keterangan',
        'berkas_pdf_path',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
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
