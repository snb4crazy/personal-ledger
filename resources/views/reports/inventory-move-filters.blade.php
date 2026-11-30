<p>Inclusive recorded dates: {{ $from }} to {{ $to }} ({{ config('app.timezone') }}).</p>
<p>Item: {{ $filters['item_name'] ?? 'Any' }} |
    From: {{ $filters['from_unassigned'] ? 'Unassigned' : ($filters['from_location'] ?? 'Any') }} |
    To: {{ $filters['to_unassigned'] ? 'Unassigned' : ($filters['to_location'] ?? 'Any') }} |
    Method: {{ $filters['method'] === 'edit' ? 'Location edited' : ($filters['method'] === 'move' ? 'Move' : 'Any') }}</p>
