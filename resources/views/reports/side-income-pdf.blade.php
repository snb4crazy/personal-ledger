<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Received income report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #999; padding: 4px; text-align: left; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
        tr { page-break-inside: avoid; } thead { display: table-header-group; }
    </style>
</head>
<body>
    <h1>Received income report</h1>
    <p>Inclusive period: {{ $from }} to {{ $to }}. This report does not determine tax liability.</p>
    <h2>Totals by currency</h2>
    @forelse ($totals as $currency => $amount)<p>{{ $currency }} {{ $amount }}</p>
    @empty<p>No received income for this period.</p>@endforelse
    <h2>Entries ({{ $entries->count() }})</h2>
    <table>
        <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Institution</th><th>Description</th><th>Notes</th><th>Evidence URL</th></tr></thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <td>{{ $entry->received_on->format('Y-m-d') }}</td><td>{{ $entry->type }}</td>
                <td>{{ $entry->amount() }} {{ $entry->currency }}</td><td>{{ $entry->institution }}</td>
                <td>{{ $entry->description }}</td><td>{{ $entry->notes }}</td><td>{{ $entry->evidence_url }}</td>
            </tr>
        @empty<tr><td colspan="7">No entries for this period.</td></tr>@endforelse
        </tbody>
    </table>
</body>
</html>
