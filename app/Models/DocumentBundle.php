<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DocumentBundle extends Model
{
    protected $table = 'document_bundles';

    protected $fillable = [
        'uuid',
        'recomendation_id',
        'socmed_id',
        'newspaper_id',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function recomendation(): BelongsTo
    {
        return $this->belongsTo(Recomendation::class);
    }

    public function socmed(): BelongsTo
    {
        return $this->belongsTo(Socmed::class);
    }

    public function newspaper(): BelongsTo
    {
        return $this->belongsTo(Newspaper::class);
    }
}
