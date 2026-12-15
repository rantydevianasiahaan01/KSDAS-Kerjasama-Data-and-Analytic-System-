<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;

/**
 * Model read-only untuk PostgreSQL View `v_naskah_untuk_modul_c` (Kontrak Antarmuka KA-B05).
 */
class VNaskahUntukModulC extends Model
{
    protected $table = 'v_naskah_untuk_modul_c';

    protected $primaryKey = 'id';

    public $timestamps = false;

    public $incrementing = false;

    protected $casts = [
        'tgl_mulai' => 'date:Y-m-d',
        'tgl_berakhir' => 'date:Y-m-d',
        'is_magang' => 'boolean',
        'akan_berakhir' => 'boolean',
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
        'units' => 'array',
        'tridharma' => 'array',
        // Audit B11: kolom kontrak tambahan.
        'is_pembelajaran_luar_kampus' => 'boolean',
        'is_tanpa_batas_waktu' => 'boolean',
        'prodi_uuid' => 'array',
    ];
}
