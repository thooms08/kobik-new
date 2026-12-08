<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RComunication extends Model
{
    protected $table = 'r_comunications';
    protected $fillable = [
        'recomendation_id',
        'issue_id',
        'content',
    ];

    public function recomendation(): BelongsTo
    {
        return $this->belongsTo(Recomendation::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
