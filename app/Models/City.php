<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'state',
        'country',
        'timezone',
        'eta_mins',
        'sample_area',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'eta_mins' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function cityServicePrices(): HasMany
    {
        return $this->hasMany(CityServicePrice::class);
    }

    public function providerServiceAreas(): HasMany
    {
        return $this->hasMany(ProviderServiceArea::class);
    }
}

