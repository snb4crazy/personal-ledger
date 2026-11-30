@extends('layouts.income')
@section('title', 'Received income report')
@section('content')
    <h1>Received income report</h1>
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('side-incomes.index') }}">Manage side income</a></p>
    <p class="muted">Received entries only. This report does not determine tax liability.</p>
    <form class="panel" method="get" action="{{ route('reports.side-incomes') }}">
        @if ($errors->any())<div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <label for="from">From</label><input id="from" type="date" name="from" required value="{{ old('from', $from) }}">
        <label for="to">Through</label><input id="to" type="date" name="to" required value="{{ old('to', $to) }}">
        <p><button type="submit">Show report</button>
            <a class="button" href="{{ route('reports.side-incomes.pdf', ['from' => $from, 'to' => $to]) }}">Download PDF</a></p>
    </form>
    <section class="panel">
        <h2>Totals by currency</h2>
        @forelse ($totals as $currency => $amount)
            <p>{{ $currency }} {{ $amount }}</p>
        @empty
            <p>No received income for this period.</p>
        @endforelse
    </section>
    <section class="panel table-scroll">
        <h2>Entries ({{ $entries->count() }})</h2>
        <table>
            <thead><tr><th>Date received</th><th>Type</th><th>Amount</th><th>Institution</th><th>Description</th><th>Notes</th><th>Evidence</th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $entry->received_on->format('Y-m-d') }}</td><td>{{ $entry->type }}</td>
                    <td>{{ $entry->amount() }} {{ $entry->currency }}</td><td>{{ $entry->institution }}</td>
                    <td>{{ $entry->description }}</td><td>{{ $entry->notes }}</td>
                    <td>@if ($entry->evidence_url)<a href="{{ $entry->evidence_url }}" target="_blank" rel="noopener noreferrer">Open link</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7">No entries for this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
