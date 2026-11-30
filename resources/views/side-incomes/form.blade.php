@extends('layouts.income')
@section('title', $income ? 'Edit entry' : 'Add entry')
@section('content')
    <h1>{{ $income ? 'Edit entry' : 'Add entry' }}</h1>
    <p><a href="{{ route('side-incomes.index') }}">Back to side income</a></p>
    <form class="panel" method="post" action="{{ $income ? route('side-incomes.update', $income->id) : route('side-incomes.store') }}">
        @csrf
        @if ($income) @method('PATCH') @endif
        @if ($errors->any())
            <div class="error" role="alert"><p>Please correct the following:</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <label for="amount">Amount</label>
        <input id="amount" name="amount" type="text" inputmode="decimal" required placeholder="12.50" value="{{ old('amount', $income?->amount()) }}">
        <label for="currency">Currency</label>
        <select id="currency" name="currency" required>
            <option value="">Select a currency</option>
            @foreach (\App\Services\SideIncomeInput::CURRENCIES as $currency)
                <option value="{{ $currency }}" @selected(old('currency', $income?->currency) === $currency)>{{ $currency }}</option>
            @endforeach
        </select>
        <label for="status">Status</label>
        <select id="status" name="status" required>
            @foreach (\App\Services\SideIncomeInput::STATUSES as $status)
                <option value="{{ $status }}" @selected(old('status', $income?->status ?? 'expected') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <label for="type">Type</label>
        <select id="type" name="type" required>
            @foreach (\App\Services\SideIncomeInput::TYPES as $type)
                <option value="{{ $type }}" @selected(old('type', $income?->type ?? 'other') === $type)>{{ str_replace('_', ' ', ucfirst($type)) }}</option>
            @endforeach
        </select>
        <label for="received_on">Date received</label>
        <input id="received_on" name="received_on" type="date" value="{{ old('received_on', $income?->received_on?->format('Y-m-d')) }}">
        <p class="muted">Required when received; leave blank when expected.</p>
        <label for="institution">Institution or payer (optional)</label>
        <input id="institution" name="institution" maxlength="255" value="{{ old('institution', $income?->institution) }}">
        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" maxlength="10000">{{ old('description', $income?->description) }}</textarea>
        <label for="evidence_url">Evidence or email link (optional, HTTPS)</label>
        <input id="evidence_url" name="evidence_url" type="url" maxlength="2048" value="{{ old('evidence_url', $income?->evidence_url) }}">
        <label for="notes">Notes (optional)</label>
        <textarea id="notes" name="notes" maxlength="10000">{{ old('notes', $income?->notes) }}</textarea>
        <p><button type="submit">Save entry</button></p>
    </form>
@endsection
