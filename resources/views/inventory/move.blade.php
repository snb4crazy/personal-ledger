@extends('layouts.income')
@section('title', 'Move inventory')
@section('content')
    <h1>Move inventory</h1>
    <p><a href="{{ route('web.inventory.index') }}">Back to inventory</a> | <a href="{{ route('web.inventory.moves.index') }}">Move history</a></p>
    <section class="panel">
        <p><strong>{{ $item->name }}</strong></p>
        <p>Current location: {{ $item->location ?? 'Unassigned' }}. Available quantity: {{ $item->quantity }}.</p>
        <p class="muted">Moving only part creates a separate item with the same details, including any serial number. Items are not merged automatically.</p>
        @if ($errors->any())<div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="post" action="{{ route('web.inventory.moves.store', $item->id) }}">
            @csrf
            <label for="quantity">Quantity to move</label>
            <input id="quantity" name="quantity" type="number" min="1" max="{{ $item->quantity }}" required value="{{ old('quantity', $item->quantity) }}">
            <label for="to_location">Destination location</label>
            <input id="to_location" name="to_location" maxlength="255" value="{{ old('to_location') }}">
            <p class="muted">Leave the destination blank to mark the location unassigned.</p>
            <p><button type="submit">Move item</button></p>
        </form>
    </section>
@endsection
