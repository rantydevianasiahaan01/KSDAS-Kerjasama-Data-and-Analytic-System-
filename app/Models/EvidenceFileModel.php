<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Bukti sebuah manfaat/kegiatan.
 *   Link bukti   : is_tautan = true,  file_url = alamat http(s)
 *   PDF diunggah : is_tautan = false, file_url = path di disk "local"
 *
 * @property string $id
 * @property int|null $kegiatan_id
 * @property string|null $benefit_id
 * @property string $file_name
 * @property string $file_url
 * @property string|null $mime_type
 * @property string $jenis_bukti
 * @property bool $is_tautan
 * @property int|null $ukuran
 * @property string|null $uploaded_by
 */
class EvidenceFileModel extends Model
{
    use HasUuids;

    public const JENIS_BUKTI_PENDUKUNG = 'BUKTI_PENDUKUNG';

    public const JENIS_LAPORAN_TINDAK_LANJUT = 'LAPORAN_TINDAK_LANJUT';

    /** Tabel hanya punya created_at. */
    public const UPDATED_AT = null;

    protected $table = 'evidence_files';

    protected $fillable = [
        'kegiatan_id',
        'benefit_id',
        'file_name',
        'file_url',
        'mime_type',
        'jenis_bukti',
        'is_tautan',
        'ukuran',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'is_tautan' => 'boolean',
            'ukuran' => 'integer',
        ];
    }
}
