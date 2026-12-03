<?php

namespace App\Models\ModulB;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaskahTridharma extends Model
{
    protected $table = 'naskah_tridharma';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'naskah_id',
        'tridharma',
    ];

    public function naskah(): BelongsTo
    {
        return $this->belongsTo(Naskah::class, 'naskah_id');
    }
}
