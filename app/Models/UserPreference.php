<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'locale',
    'theme',
    'accent_color',
    'notify_tasks',
    'notify_classes',
    'notify_events',
    'focus_duration_minutes',
    'short_break_minutes',
    'long_break_minutes',
    'monthly_budget_amount',
])]
class UserPreference extends Model
{
    protected $attributes = [
        'locale' => 'en',
        'theme' => 'light',
        'accent_color' => 'terracotta',
        'notify_tasks' => true,
        'notify_classes' => true,
        'notify_events' => true,
        'focus_duration_minutes' => 25,
        'short_break_minutes' => 5,
        'long_break_minutes' => 15,
    ];

    protected function casts(): array
    {
        return [
            'notify_tasks' => 'boolean',
            'notify_classes' => 'boolean',
            'notify_events' => 'boolean',
            'focus_duration_minutes' => 'integer',
            'short_break_minutes' => 'integer',
            'long_break_minutes' => 'integer',
            'monthly_budget_amount' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
