<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryMove;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryMovement
{
    public function move(Request $request, User $user, string $id): array
    {
        return DB::transaction(function () use ($request, $user, $id): array {
            $source = $user->inventoryItems()->lockForUpdate()->findOrFail($id);
            $data = $request->validate([
                'quantity' => ['required', 'integer', 'min:1', 'max:'.$source->quantity],
                'to_location' => ['present', 'nullable', 'string', 'max:255'],
            ]);
            $destinationLocation = $data['to_location'];
            if ($destinationLocation === $source->location) {
                throw ValidationException::withMessages(['to_location' => 'The destination must differ from the current location.']);
            }

            $from = $source->location;
            $quantity = (int) $data['quantity'];
            if ($quantity === $source->quantity) {
                $source->update(['location' => $destinationLocation]);
                $destination = $source;
            } else {
                $source->update(['quantity' => $source->quantity - $quantity]);
                $destination = $source->replicate();
                $destination->quantity = $quantity;
                $destination->location = $destinationLocation;
                $user->inventoryItems()->save($destination);
            }

            $move = $this->record($user, $source, $destination, $quantity, $from, $destinationLocation, 'move');

            return ['move' => $move, 'source' => $source, 'destination' => $destination];
        });
    }

    public function record(User $user, InventoryItem $source, InventoryItem $destination, int $quantity, ?string $from, ?string $to, string $method): InventoryMove
    {
        return $user->inventoryMoves()->create([
            'source_item_id' => $source->id,
            'destination_item_id' => $destination->id,
            'item_name' => $destination->name,
            'quantity' => $quantity,
            'from_location' => $from,
            'to_location' => $to,
            'method' => $method,
        ]);
    }
}
