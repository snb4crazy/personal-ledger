<?php

namespace Tests\Feature\Api;

use App\Models\Expense;
use App\Models\PendingReceiptDeletion;
use App\Models\User;
use App\Services\ReceiptStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('receipts');
        $this->withToken(User::factory()->create()->createToken('phone')->plainTextToken);
    }

    public function test_create_download_replace_and_delete_original_receipt(): void
    {
        $image = UploadedFile::fake()->image('receipt.png');
        $original = file_get_contents($image->getRealPath());
        $id = $this->postJson('/api/v1/expenses', [
            'amount' => '15.00', 'currency' => 'EUR', 'purchased_on' => '2026-11-30', 'receipt' => $image,
        ])->assertCreated()->assertJsonPath('data.has_receipt', true)->json('data.id');
        $oldPath = Expense::findOrFail($id)->receipt_path;
        Storage::disk('receipts')->assertExists($oldPath);
        $this->assertSame($original, $this->get("/api/v1/expenses/$id/receipt")->assertOk()->streamedContent());

        $this->postJson("/api/v1/expenses/$id/receipt", ['receipt' => UploadedFile::fake()->image('new.jpg')])
            ->assertOk()->assertJsonPath('data.has_receipt', true);
        $newPath = Expense::findOrFail($id)->receipt_path;
        Storage::disk('receipts')->assertMissing($oldPath);
        Storage::disk('receipts')->assertExists($newPath);
        $this->deleteJson("/api/v1/expenses/$id/receipt")->assertNoContent();
        Storage::disk('receipts')->assertMissing($newPath);
        $this->getJson("/api/v1/expenses/$id/receipt")->assertNotFound();
        $this->getJson("/api/v1/expenses/$id")->assertJsonPath('data.has_receipt', false);
    }

    public function test_multipart_expense_group_ids_have_the_same_types_as_subsequent_reads(): void
    {
        $user = User::firstOrFail();
        $category = $user->categories()->create(['name' => 'Food']);
        $context = $user->contexts()->create(['name' => 'Home']);

        $created = $this->withHeader('Accept', 'application/json')->post('/api/v1/expenses', [
            'amount' => '12.50',
            'currency' => 'EUR',
            'purchased_on' => '2026-11-30',
            'category_id' => (string) $category->id,
            'context_id' => (string) $context->id,
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])->assertCreated();

        $this->assertSame($category->id, $created->json('data.category_id'));
        $this->assertSame($context->id, $created->json('data.context_id'));
        $this->getJson('/api/v1/expenses/'.$created->json('data.id'))
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.context_id', $context->id);
    }

    public function test_receipt_validation_ownership_and_expense_deletion(): void
    {
        $id = $this->postJson('/api/v1/expenses', [
            'amount' => '1.00', 'currency' => 'EUR', 'purchased_on' => '2026-01-01',
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])->json('data.id');
        $path = Expense::findOrFail($id)->receipt_path;
        $this->postJson("/api/v1/expenses/$id/receipt", ['receipt' => UploadedFile::fake()->create('file.txt', 10)])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->postJson("/api/v1/expenses/$id/receipt", ['receipt' => UploadedFile::fake()->image('large.jpg')->size(5121)])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        config(['receipts.max_size_mb' => 1]);
        $this->postJson("/api/v1/expenses/$id/receipt", ['receipt' => UploadedFile::fake()->image('large.jpg')->size(1025)])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->patchJson("/api/v1/expenses/$id", ['receipt' => 'unexpected'])->assertUnprocessable();
        $ownerToken = $this->defaultHeaders['Authorization'];
        $this->app['auth']->forgetGuards();
        $this->withToken(User::factory()->create()->createToken('other')->plainTextToken);
        $this->getJson("/api/v1/expenses/$id/receipt")->assertNotFound();
        $this->deleteJson("/api/v1/expenses/$id/receipt")->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', $ownerToken);
        $this->deleteJson("/api/v1/expenses/$id")->assertNoContent();
        Storage::disk('receipts')->assertMissing($path);
    }

    public function test_failed_cleanup_is_reported_and_can_be_retried(): void
    {
        $id = $this->postJson('/api/v1/expenses', [
            'amount' => '1.00', 'currency' => 'EUR', 'purchased_on' => '2026-01-01',
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])->json('data.id');
        $path = Expense::findOrFail($id)->receipt_path;
        $this->app->bind(ReceiptStorage::class, fn () => new class extends ReceiptStorage
        {
            public function discard(string $path): void
            {
                throw new RuntimeException('Storage unavailable');
            }
        });

        $this->deleteJson("/api/v1/expenses/$id/receipt")->assertStatus(500);
        $this->assertDatabaseHas('pending_receipt_deletions', ['path' => $path]);
        Storage::disk('receipts')->assertExists($path);
        $this->app->bind(ReceiptStorage::class, ReceiptStorage::class);
        $this->artisan('receipts:cleanup')->assertSuccessful();
        Storage::disk('receipts')->assertMissing($path);
        $this->assertSame(0, PendingReceiptDeletion::count());
    }
}
