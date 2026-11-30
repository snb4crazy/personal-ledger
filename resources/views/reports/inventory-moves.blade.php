@extends('layouts.income')
@section('title', 'Inventory movement report')
@section('content')
    <h1>Inventory movement report</h1>
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('web.inventory.moves.index') }}">Move history</a></p>
    <p class="muted">Recorded dates are inclusive in {{ config('app.timezone') }}. History includes location edits and starts when movement tracking was installed.</p>
    <form class="panel" method="get" action="{{ route('reports.inventory-moves') }}">
        @if ($errors->any())<div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <label for="from">From</label><input id="from" type="date" name="from" required value="{{ old('from', $from) }}">
        <label for="to">Through</label><input id="to" type="date" name="to" required value="{{ old('to', $to) }}">
        <label for="item_name">Item name at time of move (exact)</label><input id="item_name" name="item_name" maxlength="255" value="{{ old('item_name', $filters['item_name']) }}">
        <label for="from_location">From location (exact)</label><input id="from_location" name="from_location" maxlength="255" value="{{ old('from_location', $filters['from_location']) }}">
        <label for="from_unassigned"><input id="from_unassigned" name="from_unassigned" type="checkbox" value="1" style="display:inline; width:auto" @checked(old('from_unassigned', $filters['from_unassigned']))> From unassigned only</label>
        <label for="to_location">To location (exact)</label><input id="to_location" name="to_location" maxlength="255" value="{{ old('to_location', $filters['to_location']) }}">
        <label for="to_unassigned"><input id="to_unassigned" name="to_unassigned" type="checkbox" value="1" style="display:inline; width:auto" @checked(old('to_unassigned', $filters['to_unassigned']))> To unassigned only</label>
        <label for="method">Method</label><select id="method" name="method">
            <option value="">All methods</option>
            <option value="move" @selected(old('method', $filters['method']) === 'move')>Move</option>
            <option value="edit" @selected(old('method', $filters['method']) === 'edit')>Location edited</option>
        </select>
        <p><button type="submit">Show report</button>
            <a href="{{ route('reports.inventory-moves') }}">Clear</a>
            @php
                $pdfFilters = array_filter($filters, fn ($value) => $value !== null && $value !== false);
                $pdfFilters = array_map(fn ($value) => $value === true ? '1' : $value, $pdfFilters);
            @endphp
            <a class="button" href="{{ route('reports.inventory-moves.pdf', ['from' => $from, 'to' => $to, ...$pdfFilters]) }}">Download PDF</a></p>
    </form>
    <section class="panel table-scroll">
        @include('reports.inventory-move-filters')
        @include('reports.inventory-move-entries')
    </section>
@endsection
