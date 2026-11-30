<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\ExpenseReportController;
use App\Http\Controllers\Api\V1\GroupingController;
use App\Http\Controllers\Api\V1\InventoryItemController;
use App\Http\Controllers\Api\V1\InventoryMoveController;
use App\Http\Controllers\Api\V1\InventoryMoveReportController;
use App\Http\Controllers\Api\V1\ReceiptController;
use App\Http\Controllers\Api\V1\SideIncomeController;
use App\Http\Controllers\Api\V1\SideIncomeReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::middleware('throttle:authentication')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/{group}', [GroupingController::class, 'index'])->whereIn('group', ['categories', 'contexts']);
        Route::post('/{group}', [GroupingController::class, 'store'])->whereIn('group', ['categories', 'contexts']);
        Route::get('/{group}/{id}', [GroupingController::class, 'show'])->whereIn('group', ['categories', 'contexts']);
        Route::patch('/{group}/{id}', [GroupingController::class, 'update'])->whereIn('group', ['categories', 'contexts']);
        Route::delete('/{group}/{id}', [GroupingController::class, 'destroy'])->whereIn('group', ['categories', 'contexts']);

        Route::apiResource('expenses', ExpenseController::class)->parameters(['expenses' => 'id'])->except('update');
        Route::patch('/expenses/{id}', [ExpenseController::class, 'update']);
        Route::get('/expenses/{id}/receipt', [ReceiptController::class, 'show']);
        Route::post('/expenses/{id}/receipt', [ReceiptController::class, 'store']);
        Route::delete('/expenses/{id}/receipt', [ReceiptController::class, 'destroy']);

        Route::apiResource('inventory/items', InventoryItemController::class)->parameters(['items' => 'id'])->except('update');
        Route::patch('/inventory/items/{id}', [InventoryItemController::class, 'update']);
        Route::post('/inventory/items/{id}/moves', [InventoryMoveController::class, 'store']);
        Route::get('/inventory/moves', [InventoryMoveController::class, 'index']);

        Route::apiResource('side-incomes', SideIncomeController::class)->parameters(['side-incomes' => 'id'])->names('api.side-incomes')->except('update');
        Route::patch('/side-incomes/{id}', [SideIncomeController::class, 'update']);

        Route::get('/reports/side-incomes', [SideIncomeReportController::class, 'show']);
        Route::get('/reports/side-incomes/pdf', [SideIncomeReportController::class, 'pdf']);
        Route::get('/reports/expenses', [ExpenseReportController::class, 'show']);
        Route::get('/reports/expenses/pdf', [ExpenseReportController::class, 'pdf']);
        Route::get('/reports/inventory-moves', [InventoryMoveReportController::class, 'show']);
        Route::get('/reports/inventory-moves/pdf', [InventoryMoveReportController::class, 'pdf']);
    });
});
