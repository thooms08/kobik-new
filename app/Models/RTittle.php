<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RTittle extends Model
{
    protected $table = 'r_tittle';

    protected $fillable = [
        'issue_id',
        'tanggal',
        'long_tittle',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function r_source(): HasOne
    {
        return $this->hasOne(RSource::class);
    }
}
