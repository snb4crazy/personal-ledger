<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryItemResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class InventoryItemController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return InventoryItemResource::collection(
            $request->user()->inventoryItems()->orderByDesc('id')->paginate(15)->withQueryString()
        );
    }

    public function store(Request $request): InventoryItemResource
    {
        $item = $request->user()->inventoryItems()->create($this->validatedData($request));

        return new InventoryItemResource($item);
    }

    public function show(Request $request, string $id): InventoryItemResource
    {
        return new InventoryItemResource($request->user()->inventoryItems()->findOrFail($id));
    }

    public function update(Request $request, string $id): InventoryItemResource
    {
        $item = $request->user()->inventoryItems()->findOrFail($id);
        $item->update($this->validatedData($request, true));

        return new InventoryItemResource($item);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->inventoryItems()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function validatedData(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'name' => [...($updating ? ['sometimes'] : []), 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
    }
}
