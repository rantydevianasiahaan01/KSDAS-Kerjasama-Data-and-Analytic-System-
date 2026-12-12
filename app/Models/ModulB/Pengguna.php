<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;

class Pengguna extends Model
{
    protected $table = 'pengguna';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'peran',
        'user_id',
        'jabatan',
        'fakultas_id',
        'prodi_id',
    ];
}
