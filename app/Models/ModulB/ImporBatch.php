<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImporBatch extends Model
{
    public const STATUS_OPTIONS = ['Pratinjau', 'Diimpor', 'Dibatalkan'];
    public const MODE_OPTIONS = ['Semua', 'Valid saja'];

    public const CREATED_AT = 'waktu_unggah';
    public const UPDATED_AT = null;

    protected $table = 'impor_batch';

    protected $fillable = [
        'jenis',
        'nama_file',
        'pengguna_id',
        'waktu_unggah',
        'jumlah_baris',
        'jumlah_valid',
        'jumlah_anomali',
        'mode_impor',
        'status',
        'diimpor_pada',
    ];

    protected $casts = [
        'waktu_unggah' => 'datetime',
        'diimpor_pada' => 'datetime',
        'jumlah_baris' => 'integer',
        'jumlah_valid' => 'integer',
        'jumlah_anomali' => 'integer',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function baris(): HasMany
    {
        return $this->hasMany(ImporBaris::class, 'impor_batch_id')->orderBy('nomor_baris_excel');
    }
}
