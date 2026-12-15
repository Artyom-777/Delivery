<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryStop extends Model
{
    protected $fillable = [
        'delivery_id',
        'restaurant_id',
        'sequence',
        'status',
        'arrived_at',
        'picked_up_at',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'arrived_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
