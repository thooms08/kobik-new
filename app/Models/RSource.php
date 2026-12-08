<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RSource extends Model
{
    protected $table = 'r_sources';

    protected $fillable = [
        'r_tittle_id',
        'source',
        'other_name',
    ];

    public function r_tittle(): BelongsTo
    {
        return $this->belongsTo(RTittle::class);
    }

    public function getDisplayLabelAttribute(): string
    {
        if ($this->source === 'other') {
            return $this->other_name ?: 'Lainnya';
        }

        return match ($this->source) {
            'instagram' => 'Instagram',
            'tiktok'    => 'TikTok',
            'facebook'  => 'Facebook',
            'x'         => 'X (Twitter)',
            'youtube'   => 'YouTube',
            'threads'   => 'Threads',
            default     => ucfirst($this->source),
        };
    }
}
