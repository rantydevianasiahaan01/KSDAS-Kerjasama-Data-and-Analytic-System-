<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Manfaat nyata sebuah naskah (US-2.15). Satu baris = satu entri di panel
 * "Manfaat & bukti pendukung". Bukti (link/PDF) ada di evidence_files.
 *
 * @property string $id
 * @property int $naskah_id
 * @property string|null $prodi_id
 * @property int|null $kegiatan_id
 * @property string $benefit_type
 * @property string $description
 * @property Carbon|null $tanggal_manfaat
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property-read Collection<int, EvidenceFileModel> $evidenceFiles
 */
class BenefitModel extends Model
{
    use HasUuids;

    protected $table = 'benefits';

    protected $fillable = [
        'naskah_id',
        'prodi_id',
        'kegiatan_id',
        'benefit_type',
        'description',
        'tanggal_manfaat',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'naskah_id' => 'integer',
            'tanggal_manfaat' => 'date:Y-m-d',
        ];
    }

    /**
     * @return HasMany<EvidenceFileModel, $this>
     */
    public function evidenceFiles(): HasMany
    {
        return $this->hasMany(EvidenceFileModel::class, 'benefit_id');
    }
}
