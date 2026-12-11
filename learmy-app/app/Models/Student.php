<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'institute_id',
        'user_id',
        'batch_id',
        'name',
        'email',
        'phone',
        'parent_name',
        'parent_phone',
        'instrument',
        'level',
        'status',
        'enrolled_on',
        'practice_token',
    ];

    protected function casts(): array
    {
        return ['enrolled_on' => 'date:Y-m-d'];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    /** The student's own login account, when linked. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Parent logins linked to this student. */
    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_user_id')->withTimestamps();
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function homeworkAssignments(): HasMany
    {
        return $this->hasMany(HomeworkAssignment::class);
    }

    public function practiceLogs(): HasMany
    {
        return $this->hasMany(PracticeLog::class, 'visitor_token', 'practice_token');
    }
}
