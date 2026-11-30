<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\InventoryMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryMoveController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return view('inventory.moves', [
            'moves' => $request->user()->inventoryMoves()->orderByDesc('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request, string $id): View
    {
        return view('inventory.move', ['item' => $request->user()->inventoryItems()->findOrFail($id)]);
    }

    public function store(Request $request, string $id, InventoryMovement $movement): RedirectResponse
    {
        $result = $movement->move($request, $request->user(), $id);

        return redirect()->route('web.inventory.index')->with('status', 'Moved '.$result['move']->quantity.' unit(s).');
    }
}
