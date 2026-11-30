@extends('layouts.income')
@section('title', 'Inventory move history')
@section('content')
    <h1>Inventory move history</h1>
    <p><a href="{{ route('web.inventory.index') }}">Back to inventory</a> | <a href="{{ route('reports.inventory-moves') }}">Movement report</a></p>
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="panel table-scroll"><table>
        <thead><tr><th>Recorded at</th><th>Item at time of move</th><th>Quantity</th><th>From</th><th>To</th><th>Method</th></tr></thead>
        <tbody>
        @forelse ($moves as $move)
            <tr><td>{{ $move->created_at->format('Y-m-d H:i:s') }}</td><td>{{ $move->item_name }}</td>
                <td>{{ $move->quantity }}</td><td>{{ $move->from_location ?? 'Unassigned' }}</td>
                <td>{{ $move->to_location ?? 'Unassigned' }}</td><td>{{ $move->method === 'edit' ? 'Location edited' : 'Move' }}</td></tr>
        @empty <tr><td colspan="6">No moves yet.</td></tr> @endforelse
        </tbody>
    </table>
    <nav class="pagination" aria-label="Pagination">
        @if ($moves->previousPageUrl())<a href="{{ $moves->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $moves->currentPage() }} of {{ $moves->lastPage() }}</span>
        @if ($moves->nextPageUrl())<a href="{{ $moves->nextPageUrl() }}">Next</a>@endif
    </nav></div>
@endsection
