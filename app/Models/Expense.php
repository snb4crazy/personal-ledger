<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = ['category_id', 'context_id', 'amount_minor', 'currency', 'purchased_on', 'note', 'receipt_path'];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'context_id' => 'integer',
            'amount_minor' => 'integer',
            'purchased_on' => 'date:Y-m-d',
        ];
    }
}
