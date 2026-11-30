<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SideIncomeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount(),
            'currency' => $this->currency,
            'status' => $this->status,
            'type' => $this->type,
            'received_on' => $this->received_on?->format('Y-m-d'),
            'description' => $this->description,
            'institution' => $this->institution,
            'evidence_url' => $this->evidence_url,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
