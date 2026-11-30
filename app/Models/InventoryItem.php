<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'name', 'description', 'location', 'quantity', 'purchase_price_minor',
        'purchase_currency', 'current_value_minor', 'current_value_currency',
        'purchased_on', 'condition', 'brand', 'model', 'serial_number',
        'warranty_expires_on', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'purchase_price_minor' => 'integer',
            'current_value_minor' => 'integer',
            'purchased_on' => 'date:Y-m-d',
            'warranty_expires_on' => 'date:Y-m-d',
        ];
    }
}
