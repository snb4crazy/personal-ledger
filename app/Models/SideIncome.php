<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SideIncome extends Model
{
    protected $fillable = [
        'amount_minor', 'currency', 'status', 'type', 'received_on',
        'description', 'institution', 'evidence_url', 'notes',
    ];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'received_on' => 'date:Y-m-d'];
    }

    public function amount(): string
    {
        return intdiv($this->amount_minor, 100).'.'.str_pad((string) ($this->amount_minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
