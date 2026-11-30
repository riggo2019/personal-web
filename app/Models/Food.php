<?php

namespace App\Models;

use App\Support\VietnameseHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Food extends Model
{
    protected $table = 'foods';

    public const CATEGORIES = [
        'Tinh bột',
        'Đạm',
        'Rau củ',
        'Trái cây',
        'Đồ uống & Gia vị',
        'Khác',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'search_name',
        'category',
        'kcal_per_100g',
        'protein_per_100g',
        'carb_per_100g',
        'fat_per_100g',
        'is_custom',
    ];

    protected function casts(): array
    {
        return [
            'kcal_per_100g' => 'float',
            'protein_per_100g' => 'float',
            'carb_per_100g' => 'float',
            'fat_per_100g' => 'float',
            'is_custom' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Food $food) {
            $food->search_name = VietnameseHelper::toSearchable($food->name);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mealEntries(): HasMany
    {
        return $this->hasMany(MealEntry::class);
    }

    public function scopeVisibleTo(Builder $query, int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->whereNull('user_id')->orWhere('user_id', $userId);
        });
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (!$term || trim($term) === '') {
            return $query;
        }

        $normalized = VietnameseHelper::toSearchable($term);

        return $query->where('search_name', 'like', '%' . $normalized . '%');
    }
}
