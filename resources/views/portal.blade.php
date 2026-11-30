@extends('layouts.income')
@section('title', 'User portal')
@section('content')
    <header>
        <div><h1>User portal</h1><p>Welcome, {{ auth()->user()->name }}.</p></div>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
    </header>
    <section class="panel">
        <h2>Expenses</h2>
        <p><a href="{{ route('web.expenses.index') }}">Manage expenses</a> | <a href="{{ route('reports.expenses') }}">Expense report</a> | <a href="{{ route('web.groups.index', 'categories') }}">Categories</a> | <a href="{{ route('web.groups.index', 'contexts') }}">Contexts</a></p>
    </section>
    <section class="panel">
        <h2>Personal inventory</h2>
        <p><a href="{{ route('web.inventory.index') }}">Manage inventory</a> | <a href="{{ route('reports.inventory-moves') }}">Inventory movement report</a></p>
    </section>
    <section class="panel">
        <h2>Side income</h2>
        <p>Manage expected and received entries or review received income by date.</p>
        <p><a href="{{ route('side-incomes.index') }}">Manage entries</a> | <a href="{{ route('reports.side-incomes') }}">Received income report</a></p>
    </section>
    <p class="muted">Reports do not determine tax liability.</p>
@endsection
