<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'location' => $this->location,
            'quantity' => $this->quantity,
            'purchase_price' => $this->formatMoney($this->purchase_price_minor),
            'purchase_currency' => $this->purchase_currency,
            'current_value' => $this->formatMoney($this->current_value_minor),
            'current_value_currency' => $this->current_value_currency,
            'purchased_on' => $this->purchased_on?->format('Y-m-d'),
            'condition' => $this->condition,
            'brand' => $this->brand,
            'model' => $this->model,
            'serial_number' => $this->serial_number,
            'warranty_expires_on' => $this->warranty_expires_on?->format('Y-m-d'),
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function formatMoney(?int $minor): ?string
    {
        return $minor === null ? null : intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
