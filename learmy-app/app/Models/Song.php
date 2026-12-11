<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Song extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'artist',
        'movie',
        'language',
        'category',
        'difficulty',
        'bpm',
        'time_signature',
        'chords',
        'melody',
        'rhythm_pattern_id',
        'trend_rank',
        'weekly_plays',
        'is_published',
        'source_note',
    ];

    protected function casts(): array
    {
        return [
            'chords' => 'array',
            'melody' => 'array',
            'is_published' => 'boolean',
            'weekly_plays' => 'integer',
            'trend_rank' => 'integer',
        ];
    }

    public function rhythmPattern(): BelongsTo
    {
        return $this->belongsTo(RhythmPattern::class);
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
