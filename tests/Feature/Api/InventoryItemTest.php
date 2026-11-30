<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryItemTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_inventory_items_can_be_created_viewed_updated_and_deleted(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);

        $id = $this->postJson('/api/v1/inventory/items', [
            'name' => 'Camera', 'description' => 'Mirrorless', 'location' => 'Office',
            'user_id' => User::factory()->create()->id,
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Camera')
            ->assertJsonMissingPath('data.user_id')
            ->assertJsonMissingPath('data.expense_id')
            ->json('data.id');
        $this->assertDatabaseHas('inventory_items', ['id' => $id, 'user_id' => $user->id]);
        $this->getJson("/api/v1/inventory/items/$id")->assertOk()
            ->assertJsonPath('data.location', 'Office');
        $this->patchJson("/api/v1/inventory/items/$id", [
            'name' => 'Camera body', 'description' => null, 'location' => null,
        ])->assertOk()->assertJsonPath('data.name', 'Camera body')
            ->assertJsonPath('data.description', null)->assertJsonPath('data.location', null);
        $this->deleteJson("/api/v1/inventory/items/$id")->assertNoContent();
        $this->getJson("/api/v1/inventory/items/$id")->assertNotFound();
    }

    public function test_item_creation_requires_only_a_valid_name_and_validates_optional_fields(): void
    {
        $this->authenticate(User::factory()->create());
        $this->postJson('/api/v1/inventory/items', ['name' => 'Book'])
            ->assertCreated()->assertJsonPath('data.description', null)->assertJsonPath('data.location', null);
        $this->postJson('/api/v1/inventory/items', [])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson('/api/v1/inventory/items', [
            'name' => str_repeat('x', 256),
            'description' => str_repeat('x', 10001),
            'location' => str_repeat('x', 256),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'description', 'location']);
        $id = $this->postJson('/api/v1/inventory/items', ['name' => 'Lamp'])->json('data.id');
        $this->patchJson("/api/v1/inventory/items/$id", ['name' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson("/api/v1/inventory/items/$id", ['location' => 'Bedroom'])
            ->assertOk()->assertJsonPath('data.name', 'Lamp');
    }

    public function test_endpoints_require_authentication_and_isolate_users(): void
    {
        $this->getJson('/api/v1/inventory/items')->assertUnauthorized();
        $this->postJson('/api/v1/inventory/items', ['name' => 'Book'])->assertUnauthorized();
        $this->getJson('/api/v1/inventory/items/1')->assertUnauthorized();
        $this->patchJson('/api/v1/inventory/items/1', ['name' => 'Book'])->assertUnauthorized();
        $this->deleteJson('/api/v1/inventory/items/1')->assertUnauthorized();

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->authenticate($owner);
        $id = $this->postJson('/api/v1/inventory/items', ['name' => 'Private item'])->json('data.id');
        $this->authenticate($other);
        $this->getJson('/api/v1/inventory/items')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/inventory/items/$id")->assertNotFound();
        $this->patchJson("/api/v1/inventory/items/$id", ['name' => 'Changed'])->assertNotFound();
        $this->deleteJson("/api/v1/inventory/items/$id")->assertNotFound();
        $this->assertDatabaseHas('inventory_items', ['id' => $id, 'user_id' => $owner->id, 'name' => 'Private item']);
    }

    public function test_list_is_paginated_and_ordered_newest_first(): void
    {
        $this->authenticate(User::factory()->create());
        for ($i = 1; $i <= 16; $i++) {
            $this->postJson('/api/v1/inventory/items', ['name' => "Item $i"])->assertCreated();
        }
        $this->getJson('/api/v1/inventory/items')->assertOk()->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)->assertJsonPath('data.0.name', 'Item 16');
        $this->getJson('/api/v1/inventory/items?page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Item 1');
        $this->getJson('/api/v1/inventory/items?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
    }

    public function test_inventory_and_expenses_have_independent_lifecycles(): void
    {
        $this->authenticate(User::factory()->create());
        $item = $this->postJson('/api/v1/inventory/items', ['name' => 'Camera'])->json('data.id');
        $expense = $this->postJson('/api/v1/expenses', [
            'amount' => '10.00', 'currency' => 'EUR', 'purchased_on' => '2026-11-30',
        ])->json('data.id');

        $this->deleteJson("/api/v1/expenses/$expense")->assertNoContent();
        $this->getJson("/api/v1/inventory/items/$item")->assertOk()->assertJsonPath('data.name', 'Camera');
        $expense = $this->postJson('/api/v1/expenses', [
            'amount' => '20.00', 'currency' => 'EUR', 'purchased_on' => '2026-11-30',
        ])->json('data.id');
        $this->deleteJson("/api/v1/inventory/items/$item")->assertNoContent();
        $this->getJson("/api/v1/expenses/$expense")->assertOk()->assertJsonPath('data.amount', '20.00');
    }

    public function test_optional_details_and_per_unit_prices_round_trip_exactly(): void
    {
        $this->authenticate(User::factory()->create());
        $response = $this->postJson('/api/v1/inventory/items', [
            'name' => 'Camera', 'quantity' => 3,
            'purchase_price' => '9999999999.99', 'purchase_currency' => 'EUR',
            'current_value' => '0.00', 'current_value_currency' => 'USD',
            'purchased_on' => '2025-01-31', 'warranty_expires_on' => '2027-01-31',
            'condition' => 'Used', 'brand' => 'Example', 'model' => 'X1',
            'serial_number' => 'ABC', 'notes' => 'Kept safe',
        ])->assertCreated()
            ->assertJsonPath('data.quantity', 3)
            ->assertJsonPath('data.purchase_price', '9999999999.99')
            ->assertJsonPath('data.current_value', '0.00');
        $id = $response->json('data.id');
        $this->getJson("/api/v1/inventory/items/$id")->assertOk()
            ->assertJsonPath('data.purchase_currency', 'EUR')
            ->assertJsonPath('data.current_value_currency', 'USD')
            ->assertJsonPath('data.purchased_on', '2025-01-31')
            ->assertJsonPath('data.warranty_expires_on', '2027-01-31')
            ->assertJsonPath('data.condition', 'Used')
            ->assertJsonPath('data.brand', 'Example')
            ->assertJsonPath('data.model', 'X1')
            ->assertJsonPath('data.serial_number', 'ABC')
            ->assertJsonPath('data.notes', 'Kept safe');
        $this->patchJson("/api/v1/inventory/items/$id", [
            'purchase_price' => '1.23', 'current_value' => null, 'current_value_currency' => null,
            'purchased_on' => null, 'notes' => null,
        ])->assertOk()->assertJsonPath('data.purchase_price', '1.23')
            ->assertJsonPath('data.purchase_currency', 'EUR')
            ->assertJsonPath('data.current_value', null)
            ->assertJsonPath('data.current_value_currency', null)
            ->assertJsonPath('data.purchased_on', null)
            ->assertJsonPath('data.notes', null);
        $this->getJson('/api/v1/inventory/items')->assertJsonPath('data.0.purchase_price', '1.23');
    }

    public function test_quantity_and_price_currency_pairs_are_validated_on_create_and_patch(): void
    {
        $this->authenticate(User::factory()->create());
        $id = $this->postJson('/api/v1/inventory/items', ['name' => 'Book'])
            ->assertCreated()->assertJsonPath('data.quantity', 1)
            ->assertJsonPath('data.purchase_price', null)->json('data.id');
        $this->postJson('/api/v1/inventory/items', [
            'name' => 'Invalid', 'quantity' => 0, 'purchase_price' => '1.00',
            'current_value_currency' => 'EUR', 'purchased_on' => '2026-02-30',
            'warranty_expires_on' => 'bad', 'brand' => str_repeat('x', 256),
            'notes' => str_repeat('x', 10001),
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'quantity', 'purchase_currency', 'current_value', 'purchased_on',
            'warranty_expires_on', 'brand', 'notes',
        ]);
        foreach (['-1.00', '1', '1.001', '10000000000.00', '01.00'] as $amount) {
            $this->patchJson("/api/v1/inventory/items/$id", [
                'purchase_price' => $amount, 'purchase_currency' => 'EUR',
            ])->assertUnprocessable()->assertJsonValidationErrors('purchase_price');
        }
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_price' => '1.00'])
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_currency');
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_price' => '1.00', 'purchase_currency' => 'EUR'])
            ->assertOk();
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_currency' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_currency');
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_price' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_price');
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_currency' => 'JPY'])
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_currency');
        $this->patchJson("/api/v1/inventory/items/$id", ['purchase_price' => null, 'purchase_currency' => null])
            ->assertOk()->assertJsonPath('data.purchase_price', null);
        $this->patchJson("/api/v1/inventory/items/$id", ['quantity' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
    }

    public function test_migration_preserves_existing_items_and_defaults_quantity(): void
    {
        $migration = require database_path('migrations/2026_11_30_210000_add_details_to_inventory_items_table.php');
        $migration->down();
        $user = User::factory()->create();
        $id = DB::table('inventory_items')->insertGetId([
            'user_id' => $user->id, 'name' => 'Existing item',
        ]);
        $migration->up();

        $this->authenticate($user);
        $this->getJson("/api/v1/inventory/items/$id")->assertOk()
            ->assertJsonPath('data.name', 'Existing item')
            ->assertJsonPath('data.quantity', 1)
            ->assertJsonPath('data.purchase_price', null);
    }
}
