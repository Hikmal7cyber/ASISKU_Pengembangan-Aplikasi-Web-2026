<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionReport extends Model
{
    protected $fillable = [
        'schedule_id',
        'material_id',
        'session_date',
        'present_asprak',
        'notes_for_dosen',
        'issues',
        'dosen_feedback',
        'is_read_by_dosen',
        'status',
        'is_exam_session',
        'exam_room',
        'exam_start_time',
        'exam_end_time',
    ];

    protected $casts = [
        'is_read_by_dosen' => 'boolean',
        'is_exam_session'  => 'boolean',
    ];

    public function schedule()
    {
        return $this->belongsTo(CourseSchedule::class, 'schedule_id');
    }

    public function material()
    {
        return $this->belongsTo(WeeklyMaterial::class, 'material_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'report_id');
    }

    public function proctors()
    {
        return $this->belongsToMany(User::class, 'report_proctors', 'report_id', 'user_id')
            ->withTimestamps();
    }
}