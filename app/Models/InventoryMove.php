<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMove extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'source_item_id', 'destination_item_id', 'item_name', 'quantity',
        'from_location', 'to_location', 'method',
    ];

    protected function casts(): array
    {
        return [
            'source_item_id' => 'integer',
            'destination_item_id' => 'integer',
            'quantity' => 'integer',
        ];
    }
}
