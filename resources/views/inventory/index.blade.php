@extends('layouts.income')
@section('title', 'Inventory')
@section('content')
    <h1>Inventory</h1>
    <p><a href="{{ route('portal') }}">Portal</a> | <a href="{{ route('web.inventory.moves.index') }}">Move history</a> | <a href="{{ route('reports.inventory-moves') }}">Movement report</a></p>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <p><a class="button" href="{{ route('web.inventory.create') }}">Add item</a></p>
    <div class="panel table-scroll"><table>
        <thead><tr><th>Name</th><th>Quantity</th><th>Location</th><th>Brand / model</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr><td>{{ $item->name }}</td><td>{{ $item->quantity }}</td><td>{{ $item->location ?? '—' }}</td>
                <td>{{ $item->brand }} {{ $item->model }}</td>
                <td><div class="actions"><a href="{{ route('web.inventory.edit', $item->id) }}">View / edit</a>
                    <a href="{{ route('web.inventory.moves.create', $item->id) }}">Move</a>
                    <form method="post" action="{{ route('web.inventory.destroy', $item->id) }}" onsubmit="return confirm('Delete this item?')">@csrf @method('DELETE')<button class="danger">Delete</button></form>
                </div></td>
            </tr>
        @empty <tr><td colspan="5">No inventory items yet.</td></tr> @endforelse
        </tbody>
    </table>
    <nav class="pagination" aria-label="Pagination">
        @if ($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Next</a>@endif
    </nav></div>
@endsection
