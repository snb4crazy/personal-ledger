<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SideIncomeListing
{
    public function paginate(Request $request, User $user): LengthAwarePaginator
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'nullable', Rule::in(SideIncomeInput::STATUSES)],
            'currency' => ['sometimes', 'nullable', Rule::in(SideIncomeInput::CURRENCIES)],
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $query = $user->sideIncomes();
        foreach (['status', 'currency'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['from'])) {
            $query->whereDate('received_on', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('received_on', '<=', $filters['to']);
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }
}
