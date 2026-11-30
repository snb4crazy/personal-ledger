<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExpenseResource;
use App\Services\ReceiptStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptController extends Controller
{
    public function show(Request $request, string $id): StreamedResponse
    {
        $expense = $request->user()->expenses()->findOrFail($id);
        abort_if($expense->receipt_path === null, 404);

        return Storage::disk('receipts')->download($expense->receipt_path);
    }

    public function store(Request $request, string $id, ReceiptStorage $storage): ExpenseResource
    {
        $expense = $request->user()->expenses()->findOrFail($id);
        $data = $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.(config('receipts.max_size_mb') * 1024)],
        ]);

        return new ExpenseResource($storage->replace($expense, $data['receipt']));
    }

    public function destroy(Request $request, string $id, ReceiptStorage $storage): Response
    {
        $path = DB::transaction(function () use ($request, $id, $storage): string {
            $expense = $request->user()->expenses()->lockForUpdate()->findOrFail($id);
            abort_if($expense->receipt_path === null, 404);
            $path = $expense->receipt_path;
            $storage->queueDeletion($path);
            $expense->update(['receipt_path' => null]);

            return $path;
        });
        $storage->cleanup($path);

        return response()->noContent();
    }
}
