<?php

namespace App\Models;

use App\Concerns\HasLocalizedFields;
use App\Enums\DonationCategoryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonationCategory extends Model
{
    use HasFactory, HasLocalizedFields, SoftDeletes;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    protected $fillable = [
        'name_bn',
        'name_en',
        'slug',
        'short_description_bn',
        'short_description_en',
        'description_bn',
        'description_en',
        'featured_image',
        'category_type',
        'suggested_amounts',
        'minimum_amount',
        'is_active',
        'is_featured',
        'sort_order',
        'accepts_zakat',
        'accepts_public_donations',
    ];

    protected function casts(): array
    {
        return [
            'category_type' => DonationCategoryType::class,
            'suggested_amounts' => 'array',
            'minimum_amount' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'accepts_zakat' => 'boolean',
            'accepts_public_donations' => 'boolean',
        ];
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
