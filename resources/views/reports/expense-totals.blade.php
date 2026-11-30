<h2>Totals by currency</h2>
@forelse ($totals as $currency => $amount)
    <p>{{ $currency }} {{ $amount }}</p>
@empty
    <p>No expenses for this period.</p>
@endforelse
@foreach (['by_category' => 'By category', 'by_context' => 'By context'] as $key => $heading)
    <h2>{{ $heading }}</h2>
    @forelse ($$key as $group)
        <p><strong>{{ $group['name'] ?? 'Unassigned' }}</strong>:
            @foreach ($group['totals'] as $currency => $amount)
                {{ $currency }} {{ $amount }}@if (! $loop->last), @endif
            @endforeach
        </p>
    @empty
        <p>No expenses for this period.</p>
    @endforelse
@endforeach
