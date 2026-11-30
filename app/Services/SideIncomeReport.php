<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class SideIncomeReport
{
    public function __construct(private ReportPeriod $period) {}

    public function build(Request $request, User $user): array
    {
        [$from, $to] = $this->period->fromRequest($request);

        $entries = $user->sideIncomes()
            ->where('status', 'received')
            ->whereDate('received_on', '>=', $from)
            ->whereDate('received_on', '<=', $to)
            ->orderBy('received_on')->orderBy('id')->get();

        $totals = new CurrencyTotals;
        foreach ($entries as $entry) {
            $totals->add($entry->currency, $entry->amount_minor);
        }

        return ['from' => $from, 'to' => $to, 'entries' => $entries, 'totals' => $totals->amounts()];
    }
}
