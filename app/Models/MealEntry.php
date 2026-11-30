<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealEntry extends Model
{
    public const MEAL_TYPES = [
        'breakfast' => 'Sáng',
        'lunch' => 'Trưa',
        'dinner' => 'Tối',
        'snack' => 'Phụ',
    ];

    protected $fillable = [
        'daily_log_id',
        'meal_type',
        'food_id',
        'food_name',
        'grams',
        'kcal',
        'protein',
        'carb',
        'fat',
        'is_one_time',
    ];

    protected function casts(): array
    {
        return [
            'grams' => 'float',
            'kcal' => 'float',
            'protein' => 'float',
            'carb' => 'float',
            'fat' => 'float',
            'is_one_time' => 'boolean',
        ];
    }

    public function dailyLog(): BelongsTo
    {
        return $this->belongsTo(DailyLog::class);
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
