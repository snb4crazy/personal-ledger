<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Services\ReceiptStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class ExpenseController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'context_id' => ['sometimes', 'integer', 'min:1'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $query = $request->user()->expenses();
        foreach (['category_id', 'context_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if (isset($filters['from'])) {
            $query->whereDate('purchased_on', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $query->whereDate('purchased_on', '<=', $filters['to']);
        }

        return ExpenseResource::collection($query->orderByDesc('purchased_on')->orderByDesc('id')->paginate(15)->withQueryString());
    }

    public function store(Request $request, ReceiptStorage $storage): ExpenseResource
    {
        $data = $this->validatedData($request);
        $path = isset($data['receipt']) ? $storage->store($data['receipt']) : null;
        unset($data['receipt']);

        try {
            $expense = DB::transaction(fn () => $request->user()->expenses()->create([...$data, 'receipt_path' => $path]));
        } catch (Throwable $exception) {
            if ($path !== null) {
                try {
                    $storage->discard($path);
                } catch (Throwable $cleanupException) {
                    Log::error('Could not remove receipt after a failed database operation.', ['path' => $path]);
                    report($cleanupException);
                }
            }
            throw $exception;
        }

        return new ExpenseResource($expense);
    }

    public function show(Request $request, string $id): ExpenseResource
    {
        return new ExpenseResource($request->user()->expenses()->findOrFail($id));
    }

    public function update(Request $request, string $id): ExpenseResource
    {
        $expense = $request->user()->expenses()->findOrFail($id);
        $expense->update($this->validatedData($request, true));

        return new ExpenseResource($expense);
    }

    public function destroy(Request $request, string $id, ReceiptStorage $storage): Response
    {
        $path = DB::transaction(function () use ($request, $id, $storage): ?string {
            $expense = $request->user()->expenses()->lockForUpdate()->findOrFail($id);
            $path = $expense->receipt_path;
            $storage->queueDeletion($path);
            $expense->delete();

            return $path;
        });
        if ($path !== null) {
            $storage->cleanup($path);
        }

        return response()->noContent();
    }

    private function validatedData(Request $request, bool $updating = false): array
    {
        $presence = $updating ? 'sometimes' : 'required';
        $data = $request->validate([
            'amount' => [$presence, 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})\.[0-9]{2}$/', 'not_in:0.00'],
            'currency' => [$presence, 'string', Rule::in(['EUR', 'USD', 'GBP', 'UAH', 'PLN'])],
            'purchased_on' => [$presence, 'date_format:Y-m-d'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $request->user()->id)],
            'context_id' => ['sometimes', 'nullable', 'integer', Rule::exists('contexts', 'id')->where('user_id', $request->user()->id)],
            'note' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'receipt' => $updating
                ? ['prohibited']
                : ['sometimes', 'file', 'mimes:jpg,jpeg,png', 'max:'.(config('receipts.max_size_mb') * 1024)],
        ]);

        if (isset($data['amount'])) {
            [$whole, $fraction] = explode('.', $data['amount']);
            $data['amount_minor'] = ((int) $whole * 100) + (int) $fraction;
            unset($data['amount']);
        }

        return $data;
    }
}
