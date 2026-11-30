@extends('layouts.income')
@section('title', 'Sign in')
@section('content')
    <h1>Sign in</h1>
    <p>Use your existing app account to manage side income. Accounts can currently be created via the API.</p>
    <form class="panel" method="post" action="{{ route('login') }}">
        @csrf
        @if ($errors->any())
            <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
        <p><button type="submit">Sign in</button></p>
    </form>
@endsection
