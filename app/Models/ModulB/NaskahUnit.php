<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaskahUnit extends Model
{
    protected $table = 'naskah_unit';

    public $timestamps = false;

    protected $fillable = [
        'naskah_id',
        'fakultas_id',
        'prodi_id',
    ];

    public function naskah(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'naskah_id');
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_id');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }
}
