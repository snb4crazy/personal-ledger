@extends('layouts.income')
@section('title', 'Expense report')
@section('content')
    <h1>Expense report</h1>
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('web.expenses.index') }}">Manage expenses</a></p>
    <p class="muted">Purchase dates are inclusive. Totals are shown separately by currency; no conversion is performed.</p>
    <form class="panel" method="get" action="{{ route('reports.expenses') }}">
        @if ($errors->any())<div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <label for="from">From</label><input id="from" type="date" name="from" required value="{{ old('from', $from) }}">
        <label for="to">Through</label><input id="to" type="date" name="to" required value="{{ old('to', $to) }}">
        <p><button type="submit">Show report</button>
            <a class="button" href="{{ route('reports.expenses.pdf', ['from' => $from, 'to' => $to]) }}">Download PDF</a></p>
    </form>
    <section class="panel">
        @include('reports.expense-totals')
    </section>
    <section class="panel table-scroll">
        @include('reports.expense-entries')
    </section>
@endsection
