<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Recomendation extends Model
{
    protected $table = "recomendations";
    protected $fillable = [
        'uuid',
        'reference_number',
        'domination',
        'conclusion',
        'letter_date',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
        ];
    }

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

    public function dears(): HasMany
    {
        return $this->hasMany(Dear::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    public function comunications(): HasMany
    {
        return $this->hasMany(RComunication::class);
    }
}
