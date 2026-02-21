<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'client_name',
        'client_phone',
        'payment_method',
        'city',
        'address',
        'items',
        'subtotal',
        'delivery_fee',
        'total_amount',
        'status',
        'notes'
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    // Helper method to get items count
    public function getItemsCountAttribute()
    {
        return count($this->items);
    }

    // Helper method to get specific item
    public function getItem($index)
    {
        return $this->items[$index] ?? null;
    }
}
