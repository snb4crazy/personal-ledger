@extends('layouts.income')
@section('title', ucfirst($group))
@section('content')
    <h1>{{ ucfirst($group) }}</h1>
    <p><a href="{{ route('web.expenses.index') }}">Back to expenses</a></p>
    @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())<div class="panel error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel" method="post" action="{{ route('web.groups.store', $group) }}">
        @csrf <label for="new-name">New name</label><input id="new-name" name="name" maxlength="255" required>
        <p><button type="submit">Add</button></p>
    </form>
    <div class="panel">
        @forelse ($records as $record)
            <div class="actions">
                <form method="post" action="{{ route('web.groups.update', [$group, $record->id]) }}">
                    @csrf @method('PATCH') <label for="name-{{ $record->id }}">Name</label>
                    <input id="name-{{ $record->id }}" name="name" value="{{ $record->name }}" maxlength="255" required>
                    <p><button type="submit">Rename</button></p>
                </form>
                <form method="post" action="{{ route('web.groups.destroy', [$group, $record->id]) }}" onsubmit="return confirm('Delete this entry?')">
                    @csrf @method('DELETE') <button class="danger">Delete</button>
                </form>
            </div>
        @empty <p>None yet.</p> @endforelse
    </div>
@endsection
