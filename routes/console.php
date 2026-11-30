<?php

use App\Services\ReceiptStorage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('receipts:cleanup', function (ReceiptStorage $storage): void {
    $storage->cleanup();
    $this->info('Pending receipt deletions processed.');
})->purpose('Retry pending receipt deletions');
