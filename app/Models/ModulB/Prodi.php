<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prodi extends Model
{
    protected $table = 'modul_b_prodi';

    public $timestamps = false;

    protected $fillable = [
        'fakultas_id',
        'kode',
        'nama',
    ];

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_id');
    }
}
