<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Komentar ketidaksesuaian pada sebuah naskah (US-5.4, S4-03).
 *
 * @property string $id
 * @property string|null $user_id
 * @property int|null $naskah_id
 * @property string $content
 * @property string $status BARU|DIBACA
 * @property string|null $dibaca_oleh
 * @property Carbon|null $dibaca_pada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CommentModel extends Model
{
    use HasUuids;

    public const STATUS_BARU = 'BARU';

    public const STATUS_DIBACA = 'DIBACA';

    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'naskah_id',
        'content',
        'status',
        'dibaca_oleh',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'naskah_id' => 'integer',
            'dibaca_pada' => 'datetime',
        ];
    }

    /** Pemilik hanya boleh mengubah/menghapus selama admin belum menandai dibaca. */
    public function isLocked(): bool
    {
        return $this->status !== self::STATUS_BARU;
    }
}
