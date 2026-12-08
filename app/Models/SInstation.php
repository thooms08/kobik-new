<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SInstation extends Model
{
    protected $table = "s_instations";
    protected $fillable = [
        'socmed_id',
        'name',
    ];

    public function socmed(): BelongsTo
    {
        return $this->belongsTo(Socmed::class);
    }
}
