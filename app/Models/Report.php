<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Report extends Model
{
    protected $fillable = [
        'uuid',
        'name',
        'user_id',
        'bulan',
        'tahun',
        'nama_ttd',
        'nip_ttd',
        'pangkat',
        'bulan_ttd',
        'mapping',
    ];

    protected $casts = [
        'bulan'   => 'integer',
        'mapping' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Report $report) {
            if (empty($report->uuid)) {
                $report->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dropExcel(): HasOne
    {
        return $this->hasOne(DropExcel::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
