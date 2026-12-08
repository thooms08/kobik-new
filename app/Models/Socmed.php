<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Socmed extends Model
{
    protected $table = "socmeds";
    protected $fillable = [
        'uuid',
        'group_uuid',
        'socmed_account',
        'news',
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

    public function s_instations(): HasMany
    {
        return $this->hasMany(SInstation::class);
    }

     public function s_images(): HasMany
    {
        return $this->hasMany(Simage::class);
    }
}
