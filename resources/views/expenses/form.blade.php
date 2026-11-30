@extends('layouts.income')
@section('title', $expense ? 'Edit expense' : 'Add expense')
@section('content')
    <h1>{{ $expense ? 'Edit expense' : 'Add expense' }}</h1>
    <p><a href="{{ route('web.expenses.index') }}">Back to expenses</a></p>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel" method="post" enctype="multipart/form-data" action="{{ $expense ? route('web.expenses.update', $expense->id) : route('web.expenses.store') }}">
        @csrf @if ($expense) @method('PATCH') @endif
        <label for="amount">Amount</label>
        <input id="amount" name="amount" required inputmode="decimal" placeholder="12.50" value="{{ old('amount', $expense ? intdiv($expense->amount_minor, 100).'.'.str_pad((string) ($expense->amount_minor % 100), 2, '0', STR_PAD_LEFT) : '') }}">
        <label for="currency">Currency</label><select id="currency" name="currency" required>
            <option value="">Select a currency</option>
            @foreach (['EUR', 'USD', 'GBP', 'UAH', 'PLN'] as $currency)<option value="{{ $currency }}" @selected(old('currency', $expense?->currency) === $currency)>{{ $currency }}</option>@endforeach
        </select>
        <label for="purchased_on">Purchase date</label><input id="purchased_on" type="date" name="purchased_on" required value="{{ old('purchased_on', $expense?->purchased_on?->format('Y-m-d')) }}">
        <label for="category_id">Category</label><select id="category_id" name="category_id"><option value="">None</option>
            @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $expense?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        <label for="context_id">Context</label><select id="context_id" name="context_id"><option value="">None</option>
            @foreach ($contexts as $context)<option value="{{ $context->id }}" @selected((string) old('context_id', $expense?->context_id) === (string) $context->id)>{{ $context->name }}</option>@endforeach
        </select>
        <label for="note">Note (optional)</label><textarea id="note" name="note" maxlength="10000">{{ old('note', $expense?->note) }}</textarea>
        @if (! $expense)<label for="receipt">Receipt (optional JPEG or PNG)</label><input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png">@endif
        <p><button type="submit">Save expense</button></p>
    </form>
    @if ($expense)
        <section class="panel">
            <h2>Receipt</h2>
            @if ($expense->receipt_path)
                <p><a href="{{ route('web.expenses.receipt', $expense->id) }}">Download current receipt</a></p>
                <form method="post" action="{{ route('web.expenses.receipt.destroy', $expense->id) }}">@csrf @method('DELETE')<button class="danger">Remove receipt</button></form>
            @else <p>No receipt attached.</p> @endif
            <form method="post" enctype="multipart/form-data" action="{{ route('web.expenses.receipt.store', $expense->id) }}">
                @csrf <label for="receipt">Add or replace receipt (JPEG or PNG)</label><input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png" required>
                <p><button type="submit">Upload receipt</button></p>
            </form>
        </section>
    @endif
@endsection
