<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DropExcel extends Model
{
    protected $table = 'drop_excel';

    protected $fillable = [
        'report_id',
        'file_tangkar',
        'file_rekap_tangkar',
        'file_lapor',
        'file_rekap_lapor',
        'files_meta',
    ];

    protected $casts = [
        'files_meta' => 'array',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
