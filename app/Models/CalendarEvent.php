<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title',
        'description',
        'event_date',
        'start_time',
        'end_time',
        'type',
        'location',
        'color',
        'is_all_day',
    ];

    protected $casts = [
        'event_date' => 'date',
        'is_all_day' => 'boolean',
    ];
}
