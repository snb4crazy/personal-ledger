<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'context_id' => $this->context_id,
            'amount' => intdiv($this->amount_minor, 100).'.'.str_pad((string) ($this->amount_minor % 100), 2, '0', STR_PAD_LEFT),
            'currency' => $this->currency,
            'purchased_on' => $this->purchased_on->format('Y-m-d'),
            'note' => $this->note,
            'has_receipt' => $this->receipt_path !== null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
