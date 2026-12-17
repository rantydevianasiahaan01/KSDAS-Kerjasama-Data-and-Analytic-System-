<?php

namespace App\Models\ModulB;

use App\Support\MitraWilayahResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Mitra extends Model
{
    public const ASAL_OPTIONS = [
        'Internasional',
        'Nasional',
        'Lokal/Wilayah',
        'Lokal',
    ];

    public const BIDANG_OPTIONS = [
        'Pendidikan',
        'Industri',
        'Pemerintah',
        'Lembaga',
        'Organisasi',
        'Yayasan',
        'UMKM',
        'Lainnya',
    ];

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'mitra';

    protected $fillable = [
        'nama',
        'asal_mitra',
        'bidang_mitra',
        'alamat',
        'provinsi_kode',
        'negara',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'dibuat_pada' => 'datetime',
        'diubah_pada' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $mitra): void {
            if (! Schema::hasTable('provinsi')) {
                return;
            }

            $alamatDirty = $mitra->isDirty('alamat');
            $kodeDirty = $mitra->isDirty('provinsi_kode');
            $negaraDirty = $mitra->isDirty('negara');
            $asalDirty = $mitra->isDirty('asal_mitra');

            if ($mitra->exists && ! $alamatDirty && ! $kodeDirty && ! $negaraDirty && ! $asalDirty) {
                return;
            }

            $resolved = MitraWilayahResolver::resolve(
                provinsiKode: $kodeDirty ? $mitra->provinsi_kode : ($alamatDirty ? null : $mitra->provinsi_kode),
                alamat: $mitra->alamat,
                negara: $mitra->negara,
                asalMitra: $mitra->asal_mitra,
            );

            if ($resolved !== null) {
                if (Schema::hasColumn('mitra', 'provinsi_kode')) {
                    $mitra->provinsi_kode = (string) $resolved->kode;
                }
                if (Schema::hasColumn('mitra', 'negara')) {
                    $mitra->negara = ($resolved->lingkup ?? 'nasional') === 'nasional'
                        ? 'Indonesia'
                        : (string) $resolved->nama;
                }
                if (! $mitra->isDirty('latitude') && isset($resolved->latitude) && Schema::hasColumn('mitra', 'latitude')) {
                    $mitra->latitude = (float) $resolved->latitude;
                }
                if (! $mitra->isDirty('longitude') && isset($resolved->longitude) && Schema::hasColumn('mitra', 'longitude')) {
                    $mitra->longitude = (float) $resolved->longitude;
                }
            } elseif ($alamatDirty && trim((string) $mitra->alamat) === '' && ! $kodeDirty) {
                if (Schema::hasColumn('mitra', 'provinsi_kode')) {
                    $mitra->provinsi_kode = null;
                }
                if (! $mitra->isDirty('latitude') && Schema::hasColumn('mitra', 'latitude')) {
                    $mitra->latitude = null;
                }
                if (! $mitra->isDirty('longitude') && Schema::hasColumn('mitra', 'longitude')) {
                    $mitra->longitude = null;
                }
            }
        });
    }

    public function naskah(): HasMany
    {
        return $this->hasMany(Naskah::class, 'mitra_id');
    }
}
