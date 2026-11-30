<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryMoveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_item_id' => $this->source_item_id,
            'destination_item_id' => $this->destination_item_id,
            'item_name' => $this->item_name,
            'quantity' => $this->quantity,
            'from_location' => $this->from_location,
            'to_location' => $this->to_location,
            'method' => $this->method,
            'created_at' => $this->created_at,
        ];
    }
}
