@extends('layouts.income')
@section('title', 'User portal')
@section('content')
    <header>
        <div><h1>User portal</h1><p>Welcome, {{ auth()->user()->name }}.</p></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </header>
    <section class="panel">
        <h2>Side income</h2>
        <p>Manage expected and received entries or review received income by date.</p>
        <p><a href="{{ route('side-incomes.index') }}">Manage entries</a> | <a href="{{ route('reports.side-incomes') }}">Received income report</a></p>
    </section>
    <p class="muted">Expense and inventory management are available through the API. Reports do not determine tax liability.</p>
@endsection
