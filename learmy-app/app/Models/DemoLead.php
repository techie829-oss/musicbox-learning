<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoLead extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'institute_id',
        'name',
        'email',
        'phone',
        'instrument',
        'lesson',
        'preferred_time',
        'source',
        'status',
        'assigned_student_id',
        'notes',
    ];

    public const STATUSES = ['new', 'demo_booked', 'converted', 'lost'];

    public function institute(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function assignedStudent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Student::class, 'assigned_student_id');
    }
}
