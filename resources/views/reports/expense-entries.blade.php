<h2>Expenses ({{ $entries->count() }})</h2>
<table>
    <thead><tr><th>Purchase date</th><th>Amount</th><th>Category</th><th>Context</th><th>Note</th></tr></thead>
    <tbody>
    @forelse ($entries as $entry)
        <tr>
            <td>{{ $entry->purchased_on->format('Y-m-d') }}</td>
            <td>{{ intdiv($entry->amount_minor, 100) }}.{{ str_pad((string) ($entry->amount_minor % 100), 2, '0', STR_PAD_LEFT) }} {{ $entry->currency }}</td>
            <td>{{ $categories[$entry->category_id] ?? 'Unassigned' }}</td>
            <td>{{ $contexts[$entry->context_id] ?? 'Unassigned' }}</td>
            <td>{{ $entry->note }}</td>
        </tr>
    @empty
        <tr><td colspan="5">No expenses for this period.</td></tr>
    @endforelse
    </tbody>
</table>
