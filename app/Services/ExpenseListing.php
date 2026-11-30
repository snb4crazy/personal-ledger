<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ExpenseListing
{
    public function paginate(Request $request, User $user, bool $nullableFilters = false): LengthAwarePaginator
    {
        $optional = $nullableFilters ? ['sometimes', 'nullable'] : ['sometimes'];
        $filters = $request->validate([
            'category_id' => [...$optional, 'integer', 'min:1'],
            'context_id' => [...$optional, 'integer', 'min:1'],
            'from' => [...$optional, 'date_format:Y-m-d'],
            'to' => [...$optional, 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = $user->expenses();
        foreach (['category_id', 'context_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['from'])) {
            $query->whereDate('purchased_on', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('purchased_on', '<=', $filters['to']);
        }

        return $query->orderByDesc('purchased_on')->orderByDesc('id')->paginate(15)->withQueryString();
    }
}
