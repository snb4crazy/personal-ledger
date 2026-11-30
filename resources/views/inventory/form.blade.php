@extends('layouts.income')
@section('title', $item ? 'Edit inventory item' : 'Add inventory item')
@section('content')
    <h1>{{ $item ? 'Edit inventory item' : 'Add inventory item' }}</h1>
    <p><a href="{{ route('web.inventory.index') }}">Back to inventory</a></p>
    @if ($item)<p><a href="{{ route('web.inventory.moves.create', $item->id) }}">Move all or part of this item</a></p>@endif
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel" method="post" action="{{ $item ? route('web.inventory.update', $item->id) : route('web.inventory.store') }}">
        @csrf @if ($item) @method('PATCH') @endif
        <label for="name">Name</label><input id="name" name="name" required maxlength="255" value="{{ old('name', $values['name'] ?? '') }}">
        <label for="quantity">Quantity</label><input id="quantity" name="quantity" type="number" min="1" max="2147483647" required value="{{ old('quantity', $values['quantity'] ?? 1) }}">
        @foreach (['description' => 'Description', 'location' => 'Location', 'condition' => 'Condition', 'brand' => 'Brand', 'model' => 'Model', 'serial_number' => 'Serial number'] as $field => $label)
            <label for="{{ $field }}">{{ $label }} (optional)</label>
            @if ($field === 'description')
                <textarea id="{{ $field }}" name="{{ $field }}" maxlength="10000">{{ old($field, $values[$field] ?? '') }}</textarea>
            @else
                <input id="{{ $field }}" name="{{ $field }}" maxlength="255" value="{{ old($field, $values[$field] ?? '') }}">
            @endif
        @endforeach
        @foreach (['purchase_price' => ['Purchase price per unit', 'purchase_currency'], 'current_value' => ['Current value per unit', 'current_value_currency']] as $field => [$label, $currencyField])
            <label for="{{ $field }}">{{ $label }} (optional)</label><input id="{{ $field }}" name="{{ $field }}" inputmode="decimal" placeholder="0.00" value="{{ old($field, $values[$field] ?? '') }}">
            <label for="{{ $currencyField }}">Currency</label><select id="{{ $currencyField }}" name="{{ $currencyField }}"><option value="">None</option>
                @foreach (['EUR', 'USD', 'GBP', 'UAH', 'PLN'] as $currency)<option value="{{ $currency }}" @selected(old($currencyField, $values[$currencyField] ?? '') === $currency)>{{ $currency }}</option>@endforeach
            </select>
        @endforeach
        <p class="muted">Each price and its currency must both be provided or both left blank.</p>
        @foreach (['purchased_on' => 'Purchase date', 'warranty_expires_on' => 'Warranty expiration'] as $field => $label)
            <label for="{{ $field }}">{{ $label }} (optional)</label><input id="{{ $field }}" name="{{ $field }}" type="date" value="{{ old($field, $values[$field] ?? '') }}">
        @endforeach
        <label for="notes">Notes (optional)</label><textarea id="notes" name="notes" maxlength="10000">{{ old('notes', $values['notes'] ?? '') }}</textarea>
        <p><button type="submit">Save item</button></p>
    </form>
@endsection
