<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Partnership extends Model
{
    protected $fillable = [
        'province_id',
        'institution_name',
        'expiry_date',
        'expiry_note',
        'contract_type',
        'is_active',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function getExpiryLabelAttribute(): string
    {
        if ($this->expiry_date !== null) {
            return $this->expiry_date->format('Y');
        }

        if (! empty($this->expiry_note)) {
            return (string) $this->expiry_note;
        }

        return '-';
    }
}
