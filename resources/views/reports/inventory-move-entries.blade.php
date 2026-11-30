<h2>Movements ({{ $movement_count }})</h2>
<p>Units moved across events: {{ $units_moved }}. Repeated moves of the same units are counted each time.</p>
<table>
    <thead><tr><th>Recorded at</th><th>Item at time of move</th><th>Quantity</th><th>From</th><th>To</th><th>Method</th></tr></thead>
    <tbody>
    @forelse ($entries as $entry)
        <tr><td>{{ $entry->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $entry->item_name }}</td>
            <td>{{ $entry->quantity }}</td><td>{{ $entry->from_location ?? 'Unassigned' }}</td>
            <td>{{ $entry->to_location ?? 'Unassigned' }}</td><td>{{ $entry->method === 'edit' ? 'Location edited' : 'Move' }}</td></tr>
    @empty
        <tr><td colspan="6">No movements for these filters.</td></tr>
    @endforelse
    </tbody>
</table>
