<?php

namespace App\Services;

use App\Models\User;
use Brick\Math\BigInteger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SideIncomeReport
{
    public function build(Request $request, User $user): array
    {
        $today = now();
        $data = Validator::make($request->query(), [
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ])->validate();
        $from = $data['from'] ?? $today->copy()->startOfYear()->toDateString();
        $to = $data['to'] ?? $today->toDateString();
        Validator::make(['from' => $from, 'to' => $to], [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ])->validate();

        $entries = $user->sideIncomes()
            ->where('status', 'received')
            ->whereDate('received_on', '>=', $from)
            ->whereDate('received_on', '<=', $to)
            ->orderBy('received_on')->orderBy('id')->get();

        $totals = [];
        foreach ($entries as $entry) {
            $totals[$entry->currency] = ($totals[$entry->currency] ?? BigInteger::zero())->plus($entry->amount_minor);
        }
        ksort($totals);
        $totals = array_map(function (BigInteger $minor): string {
            [$whole, $fraction] = $minor->quotientAndRemainder(100);

            return $whole.'.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
        }, $totals);

        return ['from' => $from, 'to' => $to, 'entries' => $entries, 'totals' => $totals];
    }
}
