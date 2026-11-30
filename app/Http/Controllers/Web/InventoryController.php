<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\InventoryItemController as InventoryApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryItemResource;
use App\Services\InventoryMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return view('inventory.index', [
            'items' => $request->user()->inventoryItems()->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('inventory.form', ['item' => null, 'values' => []]);
    }

    public function store(Request $request, InventoryApi $api): RedirectResponse
    {
        $api->store($request);

        return redirect()->route('web.inventory.index')->with('status', 'Item added.');
    }

    public function edit(Request $request, string $id): View
    {
        $item = $request->user()->inventoryItems()->findOrFail($id);

        return view('inventory.form', ['item' => $item, 'values' => (new InventoryItemResource($item))->resolve($request)]);
    }

    public function update(Request $request, string $id, InventoryApi $api, InventoryMovement $movement): RedirectResponse
    {
        $api->update($request, $id, $movement);

        return redirect()->route('web.inventory.index')->with('status', 'Item updated.');
    }

    public function destroy(Request $request, string $id, InventoryApi $api): RedirectResponse
    {
        $api->destroy($request, $id);

        return redirect()->route('web.inventory.index')->with('status', 'Item deleted.');
    }
}
