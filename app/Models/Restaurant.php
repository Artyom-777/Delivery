<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restaurant extends Model
{
    protected $fillable = [
        'name',
        'image',
        'description',
        'phone',
        'address',
        'opening_time',
        'closing_time',
        'latitude',
        'longitude',
        'rating_avg',
        'reviews_count',
        'is_active',
    ];

    public function foods()
    {
        return $this->hasMany(Food::class);
    }

    public function reviews()
    {
        return $this->hasMany(RestaurantReview::class);
    }

    protected function casts(): array
    {
        return [
            'rating_avg' => 'decimal:2',
            'reviews_count' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function deliveryStops(): HasMany
    {
        return $this->hasMany(DeliveryStop::class);
    }
}