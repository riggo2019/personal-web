<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FitnessProfile extends Model
{
    protected $fillable = [
        'user_id',
        'gender',
        'age',
        'height_cm',
        'start_weight_kg',
        'target_weight_kg',
        'start_date',
        'target_date',
        'weekly_goal_kg',
        'daily_deficit_goal',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'height_cm' => 'float',
            'start_weight_kg' => 'float',
            'target_weight_kg' => 'float',
            'start_date' => 'date:Y-m-d',
            'target_date' => 'date:Y-m-d',
            'weekly_goal_kg' => 'float',
            'daily_deficit_goal' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
