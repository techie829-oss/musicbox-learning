<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RhythmPattern extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'genre',
        'time_signature',
        'bpm_default',
        'difficulty',
        'steps',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function songs(): HasMany
    {
        return $this->hasMany(Song::class);
    }

    public function practiceLogs(): HasMany
    {
        return $this->hasMany(PracticeLog::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }
}
