<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Simage extends Model
{
    protected $table = 's_images';
    protected $fillable = [
        'socmed_id',
        'image',
    ];

    public function socmed(): BelongsTo
    {
        return $this->belongsTo(Socmed::class);
    }
}
