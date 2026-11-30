<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\PendingReceiptDeletion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReceiptStorage
{
    public function store(UploadedFile $file): string
    {
        return $file->store('receipts', 'receipts');
    }

    public function discard(string $path): void
    {
        Storage::disk('receipts')->delete($path);
    }

    public function queueDeletion(?string $path): void
    {
        if ($path !== null) {
            PendingReceiptDeletion::firstOrCreate(['path' => $path]);
        }
    }

    public function cleanup(?string $path = null): void
    {
        $query = PendingReceiptDeletion::query()->orderBy('id');
        if ($path !== null) {
            $query->where('path', $path);
        }
        $query->each(function (PendingReceiptDeletion $pending): void {
            $this->discard($pending->path);
            $pending->delete();
        });
    }

    public function replace(Expense $expense, UploadedFile $file): Expense
    {
        $path = $this->store($file);
        try {
            [$expense, $oldPath] = DB::transaction(function () use ($expense, $path): array {
                $locked = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();
                $oldPath = $locked->receipt_path;
                $this->queueDeletion($oldPath);
                $locked->update(['receipt_path' => $path]);

                return [$locked, $oldPath];
            });
        } catch (Throwable $exception) {
            try {
                $this->discard($path);
            } catch (Throwable $cleanupException) {
                Log::error('Could not remove receipt after a failed database operation.', ['path' => $path]);
                report($cleanupException);
            }
            throw $exception;
        }
        if ($oldPath !== null) {
            $this->cleanup($oldPath);
        }

        return $expense;
    }
}
