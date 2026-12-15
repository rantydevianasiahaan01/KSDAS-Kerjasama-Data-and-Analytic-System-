<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Komentar ketidaksesuaian pada naskah MoU/PKS/IA (US-5.4, S4-03) beserta tindak lanjut admin.
 *
 * @property string $id
 * @property string|null $user_id
 * @property int|null $naskah_id
 * @property string $content
 * @property string|null $jenis_ketidaksesuaian
 * @property string|null $bagian_naskah
 * @property string|null $nilai_seharusnya
 * @property string $status MENUNGGU|DIBACA|DITINDAKLANJUTI
 * @property string|null $dibaca_oleh
 * @property Carbon|null $dibaca_pada
 * @property string|null $ditindaklanjuti_oleh
 * @property Carbon|null $ditindaklanjuti_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CommentModel extends Model
{
    use HasUuids;

    /** Label: "Menunggu Konfirmasi". */
    public const STATUS_MENUNGGU = 'MENUNGGU';

    public const STATUS_DIBACA = 'DIBACA';

    /** Label: "Sudah Ditindaklanjuti". */
    public const STATUS_DITINDAKLANJUTI = 'DITINDAKLANJUTI';

    /** Status yang masih boleh ditindaklanjuti admin. */
    public const OPEN_STATUSES = [self::STATUS_MENUNGGU, self::STATUS_DIBACA];

    /** Status yang masih boleh diubah/dihapus pemilik: hanya sebelum dibaca admin (keputusan PM, audit M7). */
    public const EDITABLE_STATUSES = [self::STATUS_MENUNGGU];

    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'naskah_id',
        'content',
        'jenis_ketidaksesuaian',
        'bagian_naskah',
        'nilai_seharusnya',
        'status',
        'dibaca_oleh',
        'dibaca_pada',
        'ditindaklanjuti_oleh',
        'ditindaklanjuti_pada',
    ];

    protected function casts(): array
    {
        return [
            'naskah_id' => 'integer',
            'dibaca_pada' => 'datetime',
            'ditindaklanjuti_pada' => 'datetime',
        ];
    }

    /** Sudah ditindaklanjuti: admin tidak bisa menindaklanjuti lagi. */
    public function isLocked(): bool
    {
        return ! in_array($this->status, self::OPEN_STATUSES, true);
    }

    /** Pemilik hanya boleh mengubah/menghapus selama Menunggu Konfirmasi (M7). */
    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    /** Pesan untuk pemilik yang mencoba mengubah/menghapus komentar yang sudah dibaca atau ditindaklanjuti. */
    public function lockedMessage(string $verb): string
    {
        $state = $this->status === self::STATUS_DIBACA ? 'dibaca' : 'ditindaklanjuti';

        return "Komentar sudah {$state} admin dan tidak dapat {$verb}.";
    }
}
