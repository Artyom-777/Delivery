<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
    ];

    public function foods()
    {
        return $this->hasMany(Food::class);
    }
}