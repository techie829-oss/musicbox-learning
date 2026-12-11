<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkAssignment extends Model
{
    protected $fillable = [
        'institute_id',
        'student_id',
        'song_id',
        'rhythm_pattern_id',
        'title',
        'instructions',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date:Y-m-d'];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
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
