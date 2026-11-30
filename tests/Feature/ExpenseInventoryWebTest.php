<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExpenseInventoryWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected(): void
    {
        foreach (['/expenses', '/expenses/create', '/inventory', '/inventory/create', '/expense-groups/categories'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/expenses', [])->assertRedirect('/login');
        $this->post('/inventory', [])->assertRedirect('/login');
        $this->get('/expenses/1/receipt')->assertRedirect('/login');
    }

    public function test_expense_and_groups_full_browser_workflow_with_receipts(): void
    {
        Storage::fake('receipts');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/portal')->assertSee('Manage expenses')->assertSee('Manage inventory');
        $this->post('/expense-groups/categories', ['name' => 'Food'])->assertRedirect();
        $this->post('/expense-groups/contexts', ['name' => 'Home'])->assertRedirect();
        $category = $user->categories()->firstOrFail();
        $context = $user->contexts()->firstOrFail();
        $this->get('/expenses/create')->assertOk()->assertSee('Food')->assertSee('Home');
        $this->post('/expenses', [
            'amount' => '12.50', 'currency' => 'EUR', 'purchased_on' => '2026-11-30',
            'category_id' => $category->id, 'context_id' => $context->id, 'note' => '<script>x</script>',
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])->assertRedirect('/expenses');
        $expense = $user->expenses()->firstOrFail();
        $path = $expense->receipt_path;
        Storage::disk('receipts')->assertExists($path);
        $this->get('/expenses')->assertOk()->assertSee('12.50 EUR')->assertSee('Food')
            ->assertDontSee('<script>x</script>', false);
        $this->get("/expenses/{$expense->id}/edit")->assertOk()->assertSee('12.50');
        $this->get("/expenses/{$expense->id}/receipt")->assertOk();
        $this->from("/expenses/{$expense->id}/edit")->post("/expenses/{$expense->id}/receipt", [
            'receipt' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('receipt');
        Storage::disk('receipts')->assertExists($path);
        $this->delete("/expense-groups/categories/{$category->id}")->assertSessionHasErrors('group');
        $this->patch("/expense-groups/contexts/{$context->id}", ['name' => 'Travel'])->assertRedirect();
        $this->patch("/expenses/{$expense->id}", [
            'amount' => '13.00', 'currency' => 'USD', 'purchased_on' => '2026-12-01',
            'category_id' => '', 'context_id' => '', 'note' => '',
        ])->assertRedirect('/expenses');
        $this->delete("/expense-groups/categories/{$category->id}")->assertRedirect();
        $this->post("/expenses/{$expense->id}/receipt", ['receipt' => UploadedFile::fake()->image('new.jpg')])->assertRedirect();
        Storage::disk('receipts')->assertMissing($path);
        $newPath = $expense->fresh()->receipt_path;
        $this->delete("/expenses/{$expense->id}/receipt")->assertRedirect();
        Storage::disk('receipts')->assertMissing($newPath);
        $this->post("/expenses/{$expense->id}/receipt", ['receipt' => UploadedFile::fake()->image('last.png')])->assertRedirect();
        $lastPath = $expense->fresh()->receipt_path;
        $this->delete("/expenses/{$expense->id}")->assertRedirect('/expenses');
        Storage::disk('receipts')->assertMissing($lastPath);
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_inventory_full_browser_workflow_and_validation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get('/inventory/create')->assertOk()->assertSee('Warranty expiration');
        $this->post('/inventory', [
            'name' => 'Camera', 'quantity' => '2', 'purchase_price' => '10.25', 'purchase_currency' => 'EUR',
            'current_value' => '5.00', 'current_value_currency' => 'USD',
            'description' => 'Lens', 'location' => 'Office', 'condition' => 'Used',
            'brand' => 'Brand', 'model' => 'X', 'serial_number' => '123',
            'purchased_on' => '2025-01-02', 'warranty_expires_on' => '2027-01-02', 'notes' => 'Note',
        ])->assertRedirect('/inventory');
        $item = $user->inventoryItems()->firstOrFail();
        $this->get('/inventory')->assertSee('Camera')->assertSee('Office');
        $this->get("/inventory/{$item->id}/edit")->assertOk()->assertSee('10.25')->assertSee('2027-01-02')->assertSee('Note');
        $this->from("/inventory/{$item->id}/edit")->patch("/inventory/{$item->id}", [
            'name' => 'Camera', 'quantity' => 2, 'purchase_price' => '3.00', 'purchase_currency' => '',
        ])->assertSessionHasErrors('purchase_currency');
        $this->patch("/inventory/{$item->id}", [
            'name' => 'Updated', 'quantity' => 1, 'purchase_price' => '', 'purchase_currency' => '',
            'current_value' => '', 'current_value_currency' => '',
        ])->assertRedirect('/inventory');
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'name' => 'Updated', 'purchase_price_minor' => null]);
        $this->delete("/inventory/{$item->id}")->assertRedirect('/inventory');
        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    public function test_browser_routes_enforce_ownership_and_validate_input(): void
    {
        Storage::fake('receipts');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);
        $this->post('/expenses', ['amount' => '1.00', 'currency' => 'EUR', 'purchased_on' => '2026-01-01']);
        $expense = $owner->expenses()->firstOrFail();
        $this->post('/inventory', ['name' => 'Private', 'quantity' => 1]);
        $item = $owner->inventoryItems()->firstOrFail();
        $this->post('/expense-groups/categories', ['name' => 'Private']);
        $category = $owner->categories()->firstOrFail();
        $this->actingAs($other);
        foreach (["/expenses/{$expense->id}/edit", "/expenses/{$expense->id}/receipt", "/inventory/{$item->id}/edit"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->patch("/expenses/{$expense->id}", [])->assertNotFound();
        $this->delete("/expenses/{$expense->id}")->assertNotFound();
        $this->post("/expenses/{$expense->id}/receipt", [])->assertNotFound();
        $this->delete("/expenses/{$expense->id}/receipt")->assertNotFound();
        $this->patch("/inventory/{$item->id}", [])->assertNotFound();
        $this->delete("/inventory/{$item->id}")->assertNotFound();
        $this->patch("/expense-groups/categories/{$category->id}", ['name' => 'Changed'])->assertNotFound();
        $this->delete("/expense-groups/categories/{$category->id}")->assertNotFound();
        $this->get('/expenses')->assertDontSee('1.00 EUR');
        $this->get('/inventory')->assertDontSee('Private');
        $this->from('/expenses/create')->post('/expenses', [
            'amount' => '1', 'currency' => 'EUR', 'purchased_on' => '2026-01-01', 'category_id' => $category->id,
        ])->assertSessionHasErrors(['amount', 'category_id']);
    }

    public function test_expense_filters_pagination_and_inventory_pagination(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/expense-groups/categories', ['name' => 'Food']);
        $this->post('/expense-groups/contexts', ['name' => 'Home']);
        $category = $user->categories()->firstOrFail();
        $context = $user->contexts()->firstOrFail();
        for ($i = 1; $i <= 16; $i++) {
            $user->expenses()->create([
                'amount_minor' => 100, 'currency' => 'EUR', 'purchased_on' => '2026-01-10',
                'category_id' => $category->id, 'context_id' => $context->id, 'note' => "Expense $i",
            ]);
            $user->inventoryItems()->create(['name' => "Item $i", 'quantity' => 1]);
        }
        $user->expenses()->create([
            'amount_minor' => 200, 'currency' => 'EUR', 'purchased_on' => '2026-02-01', 'note' => 'Outside period',
        ]);
        $filters = http_build_query([
            'category_id' => $category->id, 'context_id' => $context->id, 'from' => '2026-01-10', 'to' => '2026-01-10',
        ]);
        $this->get("/expenses?$filters")->assertOk()->assertSee('Expense 16')->assertDontSee('Expense 1</td>', false)
            ->assertDontSee('Outside period')->assertSee('Page 1 of 2')->assertSee('category_id='.$category->id, false);
        $this->get("/expenses?$filters&page=2")->assertOk()->assertSee('Expense 1</td>', false)->assertDontSee('Expense 16');
        $this->get('/expenses?category_id=&context_id=&from=&to=')->assertOk();
        $this->get('/expenses?from=&to=2026-01-10')->assertOk()->assertDontSee('Outside period');
        $this->get('/expenses?from=2026-02-01&to=')->assertOk()->assertSee('Outside period')->assertDontSee('Expense 16');
        $this->from('/expenses')->get('/expenses?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
        $this->get('/inventory')->assertSee('Item 16')->assertDontSee('Item 1</td>', false)->assertSee('Page 1 of 2');
        $this->get('/inventory?page=2')->assertSee('Item 1</td>', false)->assertDontSee('Item 16');
        $this->from('/inventory')->get('/inventory?page=0')->assertSessionHasErrors('page');
    }

    public function test_group_names_must_be_unique_and_invalid_receipts_do_not_create_expenses(): void
    {
        Storage::fake('receipts');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->post('/expense-groups/categories', ['name' => 'Food'])->assertRedirect();
        $this->from('/expense-groups/categories')->post('/expense-groups/categories', ['name' => 'Food'])
            ->assertSessionHasErrors('name');
        $this->from('/expenses/create')->post('/expenses', [
            'amount' => '5.00', 'currency' => 'EUR', 'purchased_on' => '2026-01-01',
            'receipt' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('receipt');
        $this->assertSame(0, $user->expenses()->count());
    }
}
