<?php

use App\Http\Controllers\Web\SessionController;
use App\Http\Controllers\Web\SideIncomeController;
use App\Http\Controllers\Web\SideIncomeReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:authentication');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::view('/portal', 'portal')->name('portal');
    Route::get('/reports/side-incomes', [SideIncomeReportController::class, 'show'])->name('reports.side-incomes');
    Route::get('/reports/side-incomes/pdf', [SideIncomeReportController::class, 'pdf'])->name('reports.side-incomes.pdf');
    Route::get('/side-incomes', [SideIncomeController::class, 'index'])->name('side-incomes.index');
    Route::get('/side-incomes/create', [SideIncomeController::class, 'create'])->name('side-incomes.create');
    Route::post('/side-incomes', [SideIncomeController::class, 'store'])->name('side-incomes.store');
    Route::get('/side-incomes/{id}/edit', [SideIncomeController::class, 'edit'])->name('side-incomes.edit');
    Route::patch('/side-incomes/{id}', [SideIncomeController::class, 'update'])->name('side-incomes.update');
    Route::delete('/side-incomes/{id}', [SideIncomeController::class, 'destroy'])->name('side-incomes.destroy');
});
