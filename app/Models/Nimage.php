<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Nimage extends Model
{
    protected $table = "n_images";
    protected $fillable = [
        'newspaper_id',
        'image',
    ];

    public function newspapers(): BelongsTo
    {
        return $this->belongsTo(Newspaper::class);
    }
}
