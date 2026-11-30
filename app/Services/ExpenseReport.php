<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class ExpenseReport
{
    public function __construct(private ReportPeriod $period) {}

    public function build(Request $request, User $user): array
    {
        [$from, $to] = $this->period->fromRequest($request);
        $entries = $user->expenses()
            ->whereDate('purchased_on', '>=', $from)
            ->whereDate('purchased_on', '<=', $to)
            ->orderBy('purchased_on')->orderBy('id')->get();
        $categories = $user->categories()->pluck('name', 'id');
        $contexts = $user->contexts()->pluck('name', 'id');

        $totals = new CurrencyTotals;
        $groups = ['categories' => [], 'contexts' => []];
        foreach ($entries as $entry) {
            $totals->add($entry->currency, $entry->amount_minor);
            foreach (['categories' => 'category_id', 'contexts' => 'context_id'] as $type => $field) {
                $id = $entry->$field;
                $key = $id === null ? 'none' : 'id:'.$id;
                if (! isset($groups[$type][$key])) {
                    $names = $type === 'categories' ? $categories : $contexts;
                    $groups[$type][$key] = [
                        'id' => $id,
                        'name' => $id === null ? null : $names->get($id),
                        'totals' => new CurrencyTotals,
                    ];
                }
                $groups[$type][$key]['totals']->add($entry->currency, $entry->amount_minor);
            }
        }

        foreach ($groups as &$breakdown) {
            $breakdown = array_values($breakdown);
            usort($breakdown, fn (array $a, array $b): int => ($a['name'] === null) <=> ($b['name'] === null)
                ?: strcasecmp($a['name'] ?? '', $b['name'] ?? '') ?: ($a['id'] <=> $b['id']));
            foreach ($breakdown as &$group) {
                $group['totals'] = $group['totals']->amounts();
            }
            unset($group);
        }
        unset($breakdown);

        return [
            'from' => $from, 'to' => $to, 'entries' => $entries,
            'totals' => $totals->amounts(), 'categories' => $categories, 'contexts' => $contexts,
            'by_category' => $groups['categories'], 'by_context' => $groups['contexts'],
        ];
    }
}
