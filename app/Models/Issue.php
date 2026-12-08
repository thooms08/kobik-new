<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Issue extends Model
{
    protected $table = "issues";
    protected $fillable = [
        'recomendation_id',
        'category',
        'number_of_complaints',
    ];

    public function recomendation(): BelongsTo
    {
        return $this->belongsTo(Recomendation::class);
    }

    public function r_instations(): HasMany
    {
        return $this->hasMany(RInstation::class);
    }

    public function r_tittles(): HasMany
    {
        return $this->hasMany(RTittle::class);
    }

    public function comunications(): HasMany
    {
        return $this->hasMany(RComunication::class);
    }
}
