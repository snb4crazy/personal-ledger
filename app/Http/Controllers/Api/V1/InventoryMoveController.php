<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryItemResource;
use App\Http\Resources\InventoryMoveResource;
use App\Services\InventoryMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InventoryMoveController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return InventoryMoveResource::collection(
            $request->user()->inventoryMoves()->orderByDesc('id')->paginate(15)->withQueryString()
        );
    }

    public function store(Request $request, string $id, InventoryMovement $movement): JsonResponse
    {
        $result = $movement->move($request, $request->user(), $id);

        return response()->json(['data' => [
            'move' => (new InventoryMoveResource($result['move']))->resolve($request),
            'source_item' => (new InventoryItemResource($result['source']))->resolve($request),
            'destination_item' => (new InventoryItemResource($result['destination']))->resolve($request),
        ]], 201);
    }
}
