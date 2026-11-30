<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventoryItemResource;
use App\Models\InventoryItem;
use App\Services\InventoryMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as ValidationValidator;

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

        return new InventoryItemResource($item->refresh());
    }

    public function show(Request $request, string $id): InventoryItemResource
    {
        return new InventoryItemResource($request->user()->inventoryItems()->findOrFail($id));
    }

    public function update(Request $request, string $id, InventoryMovement $movement): InventoryItemResource
    {
        $item = DB::transaction(function () use ($request, $id, $movement): InventoryItem {
            $item = $request->user()->inventoryItems()->lockForUpdate()->findOrFail($id);
            $from = $item->location;
            $item->update($this->validatedData($request, $item));
            if ($from !== $item->location) {
                $movement->record($request->user(), $item, $item, $item->quantity, $from, $item->location, 'edit');
            }

            return $item;
        });

        return new InventoryItemResource($item);
    }

    public function destroy(Request $request, string $id): Response
    {
        $request->user()->inventoryItems()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function validatedData(Request $request, ?InventoryItem $item = null): array
    {
        $validator = Validator::make($request->all(), [
            'name' => [...($item ? ['sometimes'] : []), 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647'],
            'purchase_price' => ['sometimes', 'nullable', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})\.[0-9]{2}$/'],
            'purchase_currency' => ['sometimes', 'nullable', 'string', Rule::in(['EUR', 'USD', 'GBP', 'UAH', 'PLN'])],
            'current_value' => ['sometimes', 'nullable', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})\.[0-9]{2}$/'],
            'current_value_currency' => ['sometimes', 'nullable', 'string', Rule::in(['EUR', 'USD', 'GBP', 'UAH', 'PLN'])],
            'purchased_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'condition' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:255'],
            'model' => ['sometimes', 'nullable', 'string', 'max:255'],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:255'],
            'warranty_expires_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ]);

        $validator->after(function (ValidationValidator $validator) use ($request, $item): void {
            foreach (['purchase_price' => 'purchase_currency', 'current_value' => 'current_value_currency'] as $amount => $currency) {
                $hasAmount = $request->exists($amount) ? $request->input($amount) !== null : $item?->getAttribute($amount.'_minor') !== null;
                $hasCurrency = $request->exists($currency) ? $request->input($currency) !== null : $item?->getAttribute($currency) !== null;
                if ($hasAmount !== $hasCurrency) {
                    $field = $hasAmount ? $currency : $amount;
                    $validator->errors()->add($field, 'The price and currency must either both be set or both be null.');
                }
            }
        });

        $data = $validator->validate();
        foreach (['purchase_price', 'current_value'] as $amount) {
            if (array_key_exists($amount, $data)) {
                if ($data[$amount] === null) {
                    $data[$amount.'_minor'] = null;
                } else {
                    [$whole, $fraction] = explode('.', $data[$amount]);
                    $data[$amount.'_minor'] = ((int) $whole * 100) + (int) $fraction;
                }
                unset($data[$amount]);
            }
        }

        return $data;
    }
}
