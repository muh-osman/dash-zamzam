<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaxiOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'car_model',
        'seats_number',
        'price',
        'name',
        'phone',
        'pickup_location',
        'neighborhood',
        'pickup_date',
        'status'
    ];

    protected $casts = [
        'pickup_date' => 'datetime',
        'price' => 'decimal:2',
        'seats_number' => 'integer'
    ];
}
