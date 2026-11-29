<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'pricing_model',
        'mode',
        'duration_min',
        'base_price',
        'rating',
        'reviews_label',
        'icon_key',
        'card_gradient',
        'is_most_booked',
        'min_provider_experience_months',
        'attributes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_min' => 'integer',
            'base_price' => 'decimal:2',
            'rating' => 'decimal:2',
            'is_most_booked' => 'boolean',
            'min_provider_experience_months' => 'integer',
            'attributes' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cityPrices(): HasMany
    {
        return $this->hasMany(CityServicePrice::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ServiceAddon::class);
    }

    public function providerServices(): HasMany
    {
        return $this->hasMany(ProviderService::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }
}

