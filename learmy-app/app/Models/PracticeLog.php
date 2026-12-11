<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PracticeLog extends Model
{
    protected $fillable = [
        'visitor_token',
        'user_id',
        'activity_type',
        'song_id',
        'rhythm_pattern_id',
        'accuracy',
        'rhythm_score',
        'duration_seconds',
        'practiced_on',
    ];

    protected function casts(): array
    {
        return [
            'practiced_on' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function song(): BelongsTo
    {
        return $this->belongsTo(Song::class);
    }

    public function rhythmPattern(): BelongsTo
    {
        return $this->belongsTo(RhythmPattern::class);
    }
}
