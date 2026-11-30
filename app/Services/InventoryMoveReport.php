<?php

namespace App\Services;

use App\Models\User;
use Brick\Math\BigInteger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class InventoryMoveReport
{
    public function __construct(private ReportPeriod $period) {}

    public function build(Request $request, User $user): array
    {
        [$from, $to] = $this->period->fromRequest($request);
        $filters = Validator::make($request->query(), [
            'item_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'from_location' => ['sometimes', 'nullable', 'string', 'max:255', 'prohibited_if:from_unassigned,1'],
            'to_location' => ['sometimes', 'nullable', 'string', 'max:255', 'prohibited_if:to_unassigned,1'],
            'from_unassigned' => ['sometimes', 'nullable', Rule::in(['0', '1'])],
            'to_unassigned' => ['sometimes', 'nullable', Rule::in(['0', '1'])],
            'method' => ['sometimes', 'nullable', Rule::in(['move', 'edit'])],
        ])->validate();
        $filters = [
            'item_name' => $filters['item_name'] ?? null,
            'from_location' => $filters['from_location'] ?? null,
            'to_location' => $filters['to_location'] ?? null,
            'from_unassigned' => ($filters['from_unassigned'] ?? '0') === '1',
            'to_unassigned' => ($filters['to_unassigned'] ?? '0') === '1',
            'method' => $filters['method'] ?? null,
        ];

        $query = $user->inventoryMoves()
            ->where('created_at', '>=', Carbon::parse($from)->startOfDay())
            ->where('created_at', '<', Carbon::parse($to)->addDay()->startOfDay());
        foreach (['item_name', 'from_location', 'to_location', 'method'] as $field) {
            if ($filters[$field] !== null) {
                $query->where($field, $filters[$field]);
            }
        }
        foreach (['from', 'to'] as $side) {
            if ($filters[$side.'_unassigned']) {
                $query->whereNull($side.'_location');
            }
        }
        $entries = $query->orderBy('created_at')->orderBy('id')->get();
        $units = BigInteger::zero();
        foreach ($entries as $entry) {
            $units = $units->plus($entry->quantity);
        }

        return [
            'from' => $from,
            'to' => $to,
            'filters' => $filters,
            'entries' => $entries,
            'movement_count' => $entries->count(),
            'units_moved' => (string) $units,
        ];
    }
}
