<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Naskah extends Model
{
    public const JENIS_OPTIONS = ['MoU', 'PKS', 'IA'];
    public const TINGKAT_OPTIONS = ['Institusi', 'Unit'];
    public const STATUS_OPTIONS = ['Draft', 'Aktif', 'Nonaktif'];

    /**
     * Status yang boleh diminta klien lewat API simpan / edit (audit siklus hidup #6).
     * Nonaktif hanya ditetapkan sistem dari tgl_berakhir (v_naskah.status_terkini dan
     * fn_perbarui_status_naskah), tidak pernah diisi manual.
     */
    public const STATUS_PILIHAN_KLIEN = ['Draft', 'Aktif'];

    public const PESAN_TANPA_BATAS_BERTENTANGAN = 'Pilih salah satu: isi Tanggal berakhir, atau tandai Tanpa batas waktu (Tanggal berakhir dikosongkan).';

    public const PESAN_STATUS_NONAKTIF_MANUAL = 'Status hanya boleh Draft atau Aktif. Status Nonaktif tidak dapat diisi manual. Naskah otomatis menjadi Nonaktif setelah tanggal berakhir terlewati.';
    public const LABEL_DRAF_OPTIONS = ['Perlu PDF', 'Belum lengkap'];
    public const TRIDHARMA_OPTIONS = ['Pendidikan', 'Penelitian', 'PKM'];

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'naskah';

    protected $fillable = [
        'jenis',
        'induk_id',
        'perpanjangan_dari_id',
        'mitra_id',
        'nomor_dokumen',
        'judul',
        'tgl_mulai',
        'tgl_berakhir',
        'tingkat',
        'is_magang',
        'is_tanpa_batas_waktu',
        'is_pembelajaran_luar_kampus',
        'keterangan_tanggal_asli',
        'penandatangan_itdel',
        'penandatangan_mitra',
        'berkas_pdf_path',
        'berkas_lampiran_path',
        'status',
        'label_draf',
        'alasan_tetap_simpan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tgl_mulai' => 'date:Y-m-d',
        'tgl_berakhir' => 'date:Y-m-d',
        'is_magang' => 'boolean',
        'is_tanpa_batas_waktu' => 'boolean',
        'is_pembelajaran_luar_kampus' => 'boolean',
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
    ];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'induk_id');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'induk_id');
    }

    public function perpanjanganDari(): BelongsTo
    {
        return $this->belongsTo(self::class, 'perpanjangan_dari_id');
    }

    public function perpanjanganBerikutnya(): HasMany
    {
        return $this->hasMany(self::class, 'perpanjangan_dari_id');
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
