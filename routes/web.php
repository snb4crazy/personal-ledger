<?php

use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\ExpenseReportController;
use App\Http\Controllers\Web\GroupingController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\InventoryMoveController;
use App\Http\Controllers\Web\InventoryMoveReportController;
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
    Route::get('/reports/expenses', [ExpenseReportController::class, 'show'])->name('reports.expenses');
    Route::get('/reports/expenses/pdf', [ExpenseReportController::class, 'pdf'])->name('reports.expenses.pdf');
    Route::get('/reports/inventory-moves', [InventoryMoveReportController::class, 'show'])->name('reports.inventory-moves');
    Route::get('/reports/inventory-moves/pdf', [InventoryMoveReportController::class, 'pdf'])->name('reports.inventory-moves.pdf');
    Route::get('/expenses', [ExpenseController::class, 'index'])->name('web.expenses.index');
    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('web.expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('web.expenses.store');
    Route::get('/expenses/{id}/edit', [ExpenseController::class, 'edit'])->name('web.expenses.edit');
    Route::patch('/expenses/{id}', [ExpenseController::class, 'update'])->name('web.expenses.update');
    Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy'])->name('web.expenses.destroy');
    Route::get('/expenses/{id}/receipt', [ExpenseController::class, 'receipt'])->name('web.expenses.receipt');
    Route::post('/expenses/{id}/receipt', [ExpenseController::class, 'uploadReceipt'])->name('web.expenses.receipt.store');
    Route::delete('/expenses/{id}/receipt', [ExpenseController::class, 'deleteReceipt'])->name('web.expenses.receipt.destroy');
    Route::get('/expense-groups/{group}', [GroupingController::class, 'index'])->whereIn('group', ['categories', 'contexts'])->name('web.groups.index');
    Route::post('/expense-groups/{group}', [GroupingController::class, 'store'])->whereIn('group', ['categories', 'contexts'])->name('web.groups.store');
    Route::patch('/expense-groups/{group}/{id}', [GroupingController::class, 'update'])->whereIn('group', ['categories', 'contexts'])->name('web.groups.update');
    Route::delete('/expense-groups/{group}/{id}', [GroupingController::class, 'destroy'])->whereIn('group', ['categories', 'contexts'])->name('web.groups.destroy');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('web.inventory.index');
    Route::get('/inventory/moves', [InventoryMoveController::class, 'index'])->name('web.inventory.moves.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('web.inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('web.inventory.store');
    Route::get('/inventory/{id}/edit', [InventoryController::class, 'edit'])->name('web.inventory.edit');
    Route::get('/inventory/{id}/move', [InventoryMoveController::class, 'create'])->name('web.inventory.moves.create');
    Route::post('/inventory/{id}/move', [InventoryMoveController::class, 'store'])->name('web.inventory.moves.store');
    Route::patch('/inventory/{id}', [InventoryController::class, 'update'])->name('web.inventory.update');
    Route::delete('/inventory/{id}', [InventoryController::class, 'destroy'])->name('web.inventory.destroy');
    Route::get('/reports/side-incomes', [SideIncomeReportController::class, 'show'])->name('reports.side-incomes');
    Route::get('/reports/side-incomes/pdf', [SideIncomeReportController::class, 'pdf'])->name('reports.side-incomes.pdf');
    Route::get('/side-incomes', [SideIncomeController::class, 'index'])->name('side-incomes.index');
    Route::get('/side-incomes/create', [SideIncomeController::class, 'create'])->name('side-incomes.create');
    Route::post('/side-incomes', [SideIncomeController::class, 'store'])->name('side-incomes.store');
    Route::get('/side-incomes/{id}/edit', [SideIncomeController::class, 'edit'])->name('side-incomes.edit');
    Route::patch('/side-incomes/{id}', [SideIncomeController::class, 'update'])->name('side-incomes.update');
    Route::delete('/side-incomes/{id}', [SideIncomeController::class, 'destroy'])->name('side-incomes.destroy');
});
