<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
