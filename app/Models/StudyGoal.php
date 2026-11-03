<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyGoal extends Model
{
    protected $fillable = [
        'course_id',
        'week_start',
        'target_minutes',
    ];

    protected $casts = [
        'week_start' => 'date',
        'target_minutes' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
