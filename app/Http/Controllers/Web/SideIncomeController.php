<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SideIncomeInput;
use App\Services\SideIncomeListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SideIncomeController extends Controller
{
    public function index(Request $request, SideIncomeListing $listing): View
    {
        return view('side-incomes.index', [
            'incomes' => $listing->paginate($request, $request->user()),
        ]);
    }

    public function create(): View
    {
        return view('side-incomes.form', ['income' => null]);
    }

    public function store(Request $request, SideIncomeInput $input): RedirectResponse
    {
        $request->user()->sideIncomes()->create($input->validate($request->all()));

        return redirect()->route('side-incomes.index')->with('status', 'Entry added.');
    }

    public function edit(Request $request, string $id): View
    {
        return view('side-incomes.form', ['income' => $request->user()->sideIncomes()->findOrFail($id)]);
    }

    public function update(Request $request, string $id, SideIncomeInput $input): RedirectResponse
    {
        DB::transaction(function () use ($request, $id, $input): void {
            $income = $request->user()->sideIncomes()->lockForUpdate()->findOrFail($id);
            $income->update($input->validate($request->all(), $income));
        });

        return redirect()->route('side-incomes.index')->with('status', 'Entry updated.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $request->user()->sideIncomes()->findOrFail($id)->delete();

        return redirect()->route('side-incomes.index')->with('status', 'Entry deleted.');
    }
}
