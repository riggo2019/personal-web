<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyLog extends Model
{
    protected $fillable = [
        'user_id',
        'log_date',
        'steps',
        'bmr_snapshot',
        'tdee_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date:Y-m-d',
            'steps' => 'integer',
            'bmr_snapshot' => 'float',
            'tdee_snapshot' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workouts(): HasMany
    {
        return $this->hasMany(DailyWorkout::class)->orderBy('id');
    }

    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class)->orderBy('id');
    }
}
