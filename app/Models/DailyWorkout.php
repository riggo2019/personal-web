<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyWorkout extends Model
{
    protected $fillable = [
        'daily_log_id',
        'name',
        'met_value',
        'duration_min',
        'kcal_burned',
    ];

    protected function casts(): array
    {
        return [
            'met_value' => 'float',
            'duration_min' => 'integer',
            'kcal_burned' => 'float',
        ];
    }

    public function dailyLog(): BelongsTo
    {
        return $this->belongsTo(DailyLog::class);
    }
}
