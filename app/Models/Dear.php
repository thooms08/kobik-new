<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dear extends Model
{
    protected $table = "dears";
    protected $fillable = [
        'recomendation_id',
        'name',
    ];

    public function recomendation(): BelongsTo
    {
        return $this->belongsTo(Recomendation::class);
    }
}
