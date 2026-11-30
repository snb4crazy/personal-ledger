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
    @forelse ($entries as $entry)
        <div style="word-wrap: break-word;">
            <p><strong>Date received:</strong> {{ $entry->received_on->format('Y-m-d') }}
                <strong>Type:</strong> {{ $entry->type }}
                <strong>Amount:</strong> {{ $entry->amount() }} {{ $entry->currency }}</p>
            <p><strong>Institution:</strong> {{ $entry->institution }}</p>
            <p><strong>Description:</strong> {{ $entry->description }}</p>
            <p><strong>Notes:</strong> {{ $entry->notes }}</p>
            <p><strong>Evidence URL:</strong> {{ $entry->evidence_url }}</p>
        </div>
    @empty
        <p>No entries for this period.</p>
    @endforelse
</body>
</html>
