@extends('layouts.income')
@section('title', 'Side income')
@section('content')
    <header>
        <div><h1>Side income</h1><p class="muted">Track expected and received amounts. This is not a tax determination.</p></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </header>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('reports.side-incomes') }}">Income report</a></p>
    <p><a class="button" href="{{ route('side-incomes.create') }}">Add entry</a></p>
    <form class="panel" method="get" action="{{ route('side-incomes.index') }}">
        @if ($errors->any())<div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <label for="status">Status</label>
        <select id="status" name="status"><option value="">All statuses</option>
            @foreach (\App\Services\SideIncomeInput::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <label for="currency">Currency</label>
        <select id="currency" name="currency"><option value="">All currencies</option>
            @foreach (\App\Services\SideIncomeInput::CURRENCIES as $currency)
                <option value="{{ $currency }}" @selected(request('currency') === $currency)>{{ $currency }}</option>
            @endforeach
        </select>
        <label for="from">Received from</label><input id="from" name="from" type="date" value="{{ request('from') }}">
        <label for="to">Received through</label><input id="to" name="to" type="date" value="{{ request('to') }}">
        <p class="muted">Date filters exclude expected entries without a receipt date.</p>
        <button type="submit">Filter</button> <a href="{{ route('side-incomes.index') }}">Clear</a>
    </form>
    <div class="panel table-scroll">
        <table>
            <thead><tr><th>Received</th><th>Status</th><th>Type</th><th>Amount</th><th>Institution</th><th>Description</th><th>Evidence</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse ($incomes as $income)
                <tr>
                    <td>{{ $income->received_on?->format('Y-m-d') ?? '—' }}</td>
                    <td>{{ ucfirst($income->status) }}</td>
                    <td>{{ str_replace('_', ' ', ucfirst($income->type)) }}</td>
                    <td>{{ $income->amount() }} {{ $income->currency }}</td>
                    <td>{{ $income->institution ?? '—' }}</td>
                    <td>{{ $income->description ?? '—' }}</td>
                    <td>@if ($income->evidence_url)<a href="{{ $income->evidence_url }}" target="_blank" rel="noopener noreferrer">Open link</a>@else — @endif</td>
                    <td><div class="actions">
                        <a href="{{ route('side-incomes.edit', $income->id) }}">Edit</a>
                        <form method="post" action="{{ route('side-incomes.destroy', $income->id) }}" onsubmit="return confirm('Delete this entry?')">
                            @csrf @method('DELETE') <button class="danger" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="8">No entries yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <nav class="pagination" aria-label="Pagination">
            @if ($incomes->previousPageUrl())<a href="{{ $incomes->previousPageUrl() }}">Previous</a>@endif
            <span>Page {{ $incomes->currentPage() }} of {{ $incomes->lastPage() }}</span>
            @if ($incomes->nextPageUrl())<a href="{{ $incomes->nextPageUrl() }}">Next</a>@endif
        </nav>
    </div>
@endsection
