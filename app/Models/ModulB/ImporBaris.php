<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImporBaris extends Model
{
    public const HASIL_VALID = 'Valid';
    public const HASIL_ANOMALI = 'Anomali';

    protected $table = 'impor_baris';

    public $timestamps = false;

    protected $fillable = [
        'impor_batch_id',
        'nomor_baris_excel',
        'data_asli',
        'hasil',
        'alasan',
        'duplikat_naskah_id',
        'naskah_id',
    ];

    protected $casts = [
        'nomor_baris_excel' => 'integer',
        'data_asli' => 'array',
        'alasan' => 'array',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImporBatch::class, 'impor_batch_id');
    }

    public function duplikatNaskah(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'duplikat_naskah_id');
    }

    public function naskah(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'naskah_id');
    }
}
