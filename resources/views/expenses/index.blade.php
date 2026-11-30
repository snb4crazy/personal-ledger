@extends('layouts.income')
@section('title', 'Expenses')
@section('content')
    <h1>Expenses</h1>
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('reports.expenses') }}">Expense report</a> | <a href="{{ route('web.groups.index', 'categories') }}">Categories</a> | <a href="{{ route('web.groups.index', 'contexts') }}">Contexts</a></p>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    <p><a class="button" href="{{ route('web.expenses.create') }}">Add expense</a></p>
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel" method="get" action="{{ route('web.expenses.index') }}">
        <label for="category_id">Category</label><select id="category_id" name="category_id"><option value="">All</option>
            @foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <label for="context_id">Context</label><select id="context_id" name="context_id"><option value="">All</option>
            @foreach ($contexts as $id => $name)<option value="{{ $id }}" @selected((string) request('context_id') === (string) $id)>{{ $name }}</option>@endforeach
        </select>
        <label for="from">From</label><input id="from" type="date" name="from" value="{{ request('from') }}">
        <label for="to">To</label><input id="to" type="date" name="to" value="{{ request('to') }}">
        <p><button type="submit">Filter</button> <a href="{{ route('web.expenses.index') }}">Clear</a></p>
    </form>
    <div class="panel table-scroll"><table>
        <thead><tr><th>Date</th><th>Amount</th><th>Category</th><th>Context</th><th>Note</th><th>Receipt</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($expenses as $expense)
            <tr>
                <td>{{ $expense->purchased_on->format('Y-m-d') }}</td>
                <td>{{ intdiv($expense->amount_minor, 100) }}.{{ str_pad((string) ($expense->amount_minor % 100), 2, '0', STR_PAD_LEFT) }} {{ $expense->currency }}</td>
                <td>{{ $categories[$expense->category_id] ?? '—' }}</td><td>{{ $contexts[$expense->context_id] ?? '—' }}</td>
                <td>{{ $expense->note ?? '—' }}</td>
                <td>@if ($expense->receipt_path)<a href="{{ route('web.expenses.receipt', $expense->id) }}">Download</a>@else — @endif</td>
                <td><div class="actions"><a href="{{ route('web.expenses.edit', $expense->id) }}">Edit</a>
                    <form method="post" action="{{ route('web.expenses.destroy', $expense->id) }}" onsubmit="return confirm('Delete this expense?')">@csrf @method('DELETE')<button class="danger">Delete</button></form>
                </div></td>
            </tr>
        @empty <tr><td colspan="7">No expenses found.</td></tr> @endforelse
        </tbody>
    </table>
    <nav class="pagination" aria-label="Pagination">
        @if ($expenses->previousPageUrl())<a href="{{ $expenses->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $expenses->currentPage() }} of {{ $expenses->lastPage() }}</span>
        @if ($expenses->nextPageUrl())<a href="{{ $expenses->nextPageUrl() }}">Next</a>@endif
    </nav></div>
@endsection
