<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\ExpenseController as ExpenseApi;
use App\Http\Controllers\Api\V1\ReceiptController as ReceiptApi;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\ExpenseListing;
use App\Services\ReceiptStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request, ExpenseListing $listing): View
    {
        return view('expenses.index', [
            'expenses' => $listing->paginate($request, $request->user(), nullableFilters: true),
            'categories' => $request->user()->categories()->orderBy('name')->pluck('name', 'id'),
            'contexts' => $request->user()->contexts()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request);
    }

    public function store(Request $request, ExpenseApi $api, ReceiptStorage $storage): RedirectResponse
    {
        $api->store($request, $storage);

        return redirect()->route('web.expenses.index')->with('status', 'Expense added.');
    }

    public function edit(Request $request, string $id): View
    {
        return $this->form($request, $request->user()->expenses()->findOrFail($id));
    }

    public function update(Request $request, string $id, ExpenseApi $api): RedirectResponse
    {
        $api->update($request, $id);

        return redirect()->route('web.expenses.index')->with('status', 'Expense updated.');
    }

    public function destroy(Request $request, string $id, ExpenseApi $api, ReceiptStorage $storage): RedirectResponse
    {
        $api->destroy($request, $id, $storage);

        return redirect()->route('web.expenses.index')->with('status', 'Expense deleted.');
    }

    public function receipt(Request $request, string $id, ReceiptApi $api): StreamedResponse
    {
        return $api->show($request, $id);
    }

    public function uploadReceipt(Request $request, string $id, ReceiptApi $api, ReceiptStorage $storage): RedirectResponse
    {
        $api->store($request, $id, $storage);

        return redirect()->route('web.expenses.edit', $id)->with('status', 'Receipt saved.');
    }

    public function deleteReceipt(Request $request, string $id, ReceiptApi $api, ReceiptStorage $storage): RedirectResponse
    {
        $api->destroy($request, $id, $storage);

        return redirect()->route('web.expenses.edit', $id)->with('status', 'Receipt removed.');
    }

    private function form(Request $request, ?Expense $expense = null): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            'categories' => $request->user()->categories()->orderBy('name')->get(),
            'contexts' => $request->user()->contexts()->orderBy('name')->get(),
        ]);
    }
}
