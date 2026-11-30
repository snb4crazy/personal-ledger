<?php

namespace Tests\Feature;

use App\Models\InventoryMove;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class InventoryMoveTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_and_full_moves_preserve_quantities_details_and_history(): void
    {
        $user = User::factory()->create();
        $item = $user->inventoryItems()->create([
            'name' => 'Camera', 'quantity' => 5, 'location' => 'Office',
            'description' => 'Kit', 'purchase_price_minor' => 12345, 'purchase_currency' => 'EUR',
            'current_value_minor' => 9000, 'current_value_currency' => 'USD',
            'serial_number' => 'ABC', 'purchased_on' => '2025-01-01', 'notes' => 'Test',
        ]);
        $token = $user->createToken('phone')->plainTextToken;
        $response = $this->withToken($token)->postJson("/api/v1/inventory/items/{$item->id}/moves", [
            'quantity' => 2, 'to_location' => 'Home',
        ])->assertCreated()
            ->assertJsonPath('data.source_item.quantity', 3)
            ->assertJsonPath('data.source_item.location', 'Office')
            ->assertJsonPath('data.destination_item.quantity', 2)
            ->assertJsonPath('data.destination_item.location', 'Home')
            ->assertJsonPath('data.destination_item.purchase_price', '123.45')
            ->assertJsonPath('data.destination_item.current_value', '90.00')
            ->assertJsonPath('data.destination_item.serial_number', 'ABC')
            ->assertJsonPath('data.move.quantity', 2)
            ->assertJsonPath('data.move.from_location', 'Office')
            ->assertJsonPath('data.move.to_location', 'Home')
            ->assertJsonPath('data.move.method', 'move');
        $destinationId = $response->json('data.destination_item.id');
        $this->assertNotSame($item->id, $destinationId);
        $this->assertSame($item->id, $response->json('data.move.source_item_id'));
        $this->assertSame($destinationId, $response->json('data.move.destination_item_id'));
        $this->assertDatabaseHas('inventory_items', ['id' => $destinationId, 'user_id' => $user->id, 'description' => 'Kit', 'notes' => 'Test']);
        $this->withToken($token)->postJson("/api/v1/inventory/items/$destinationId/moves", [
            'quantity' => 2, 'to_location' => null,
        ])->assertCreated()->assertJsonPath('data.source_item.id', $destinationId)
            ->assertJsonPath('data.destination_item.id', $destinationId)
            ->assertJsonPath('data.destination_item.quantity', 2)->assertJsonPath('data.destination_item.location', null);
        $this->assertSame(2, $user->inventoryItems()->count());
        $this->withToken($token)->getJson('/api/v1/inventory/moves')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.from_location', 'Home')->assertJsonPath('data.0.to_location', null)
            ->assertJsonPath('data.1.item_name', 'Camera')->assertJsonMissingPath('data.0.user_id');
        $this->withToken($token)->deleteJson("/api/v1/inventory/items/$destinationId")->assertNoContent();
        $this->withToken($token)->getJson('/api/v1/inventory/moves')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.destination_item_id', $destinationId);
    }

    public function test_validation_and_owner_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item = $owner->inventoryItems()->create(['name' => 'Private', 'quantity' => 3, 'location' => 'Home']);
        $this->getJson('/api/v1/inventory/moves')->assertUnauthorized();
        $this->postJson("/api/v1/inventory/items/{$item->id}/moves", [])->assertUnauthorized();
        $this->get('/inventory/moves')->assertRedirect('/login');
        $this->get("/inventory/{$item->id}/move")->assertRedirect('/login');
        $this->post("/inventory/{$item->id}/move", [])->assertRedirect('/login');
        $this->withToken($other->createToken('other')->plainTextToken)
            ->postJson("/api/v1/inventory/items/{$item->id}/moves", [])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $token = $owner->createToken('test')->plainTextToken;
        foreach ([0, 4, -1, 1.5, 'bad'] as $quantity) {
            $this->withToken($token)->postJson("/api/v1/inventory/items/{$item->id}/moves", [
                'quantity' => $quantity, 'to_location' => 'Work',
            ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        }
        $this->withToken($token)->postJson("/api/v1/inventory/items/{$item->id}/moves", ['quantity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('to_location');
        $this->withToken($token)->postJson("/api/v1/inventory/items/{$item->id}/moves", ['quantity' => 1, 'to_location' => 'Home'])
            ->assertUnprocessable()->assertJsonValidationErrors('to_location');
        $this->withToken($token)->postJson("/api/v1/inventory/items/{$item->id}/moves", ['quantity' => 1, 'to_location' => str_repeat('x', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('to_location');
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(0, $owner->inventoryMoves()->count());
        $this->actingAs($other)->get("/inventory/{$item->id}/move")->assertNotFound();
        $this->actingAs($other)->post("/inventory/{$item->id}/move", [])->assertNotFound();
    }

    public function test_location_edits_are_recorded_and_history_is_private(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $item = $user->inventoryItems()->create(['name' => 'Book', 'location' => 'Office', 'quantity' => 2]);
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->patchJson("/api/v1/inventory/items/{$item->id}", [
            'location' => 'Bedroom', 'quantity' => 3, 'name' => 'Books',
        ])->assertOk();
        $this->withToken($token)->patchJson("/api/v1/inventory/items/{$item->id}", ['name' => 'New name'])->assertOk();
        $this->withToken($token)->getJson('/api/v1/inventory/moves')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.method', 'edit')->assertJsonPath('data.0.item_name', 'Books')
            ->assertJsonPath('data.0.quantity', 3)->assertJsonPath('data.0.from_location', 'Office')
            ->assertJsonPath('data.0.to_location', 'Bedroom');
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('other')->plainTextToken)->getJson('/api/v1/inventory/moves')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($other)->get('/inventory/moves')->assertDontSee('Books');
    }

    public function test_browser_move_and_history_workflow(): void
    {
        $user = User::factory()->create();
        $item = $user->inventoryItems()->create(['name' => '<Book>', 'quantity' => 4, 'location' => 'Home']);
        $this->actingAs($user);
        $this->get('/inventory')->assertSee('Move history')->assertSee('Move');
        $this->get("/inventory/{$item->id}/move")->assertOk()->assertSee('&lt;Book&gt;', false)->assertSee('Available quantity: 4');
        $this->from("/inventory/{$item->id}/move")->post("/inventory/{$item->id}/move", [
            'quantity' => 5, 'to_location' => 'Work',
        ])->assertSessionHasErrors('quantity');
        $this->post("/inventory/{$item->id}/move", ['quantity' => 2, 'to_location' => 'Work'])
            ->assertRedirect('/inventory')->assertSessionHas('status');
        $this->get('/inventory/moves')->assertOk()->assertSee('&lt;Book&gt;', false)->assertSee('Home')->assertSee('Work');
        $this->patch("/inventory/{$item->id}", ['location' => 'Garage'])->assertRedirect('/inventory');
        $this->get('/inventory/moves')->assertSee('Location edited')->assertSee('Garage');
        $this->assertSame(2, $item->fresh()->quantity);
    }

    public function test_failed_history_insert_rolls_back_partial_move(): void
    {
        $user = User::factory()->create();
        $item = $user->inventoryItems()->create(['name' => 'Book', 'quantity' => 3, 'location' => 'Home']);
        InventoryMove::creating(fn () => throw new RuntimeException('Simulated history failure'));
        try {
            $this->withoutExceptionHandling()->actingAs($user)->post("/inventory/{$item->id}/move", [
                'quantity' => 1, 'to_location' => 'Office',
            ]);
            $this->fail('The history failure should propagate.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated history failure', $exception->getMessage());
        } finally {
            InventoryMove::flushEventListeners();
        }
        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(1, $user->inventoryItems()->count());
        $this->assertSame(0, $user->inventoryMoves()->count());
    }

    public function test_failed_history_insert_rolls_back_full_move_and_location_edit(): void
    {
        $user = User::factory()->create();
        $item = $user->inventoryItems()->create(['name' => 'Book', 'quantity' => 3, 'location' => 'Home']);
        InventoryMove::creating(fn () => throw new RuntimeException('Simulated history failure'));
        try {
            foreach (['move', 'edit'] as $action) {
                try {
                    if ($action === 'move') {
                        $this->withoutExceptionHandling()->actingAs($user)->post("/inventory/{$item->id}/move", [
                            'quantity' => 3, 'to_location' => 'Office',
                        ]);
                    } else {
                        $this->withoutExceptionHandling()->actingAs($user)->patch("/inventory/{$item->id}", [
                            'name' => 'Changed', 'location' => 'Office',
                        ]);
                    }
                    $this->fail('The history failure should propagate.');
                } catch (RuntimeException $exception) {
                    $this->assertSame('Simulated history failure', $exception->getMessage());
                }
                $this->assertSame('Home', $item->fresh()->location);
                $this->assertSame('Book', $item->fresh()->name);
            }
        } finally {
            InventoryMove::flushEventListeners();
        }
        $this->assertSame(0, $user->inventoryMoves()->count());
    }

    public function test_history_is_paginated_and_rejects_invalid_page(): void
    {
        $user = User::factory()->create();
        $item = $user->inventoryItems()->create(['name' => 'Book', 'quantity' => 1]);
        for ($i = 1; $i <= 16; $i++) {
            $user->inventoryMoves()->create([
                'source_item_id' => $item->id, 'destination_item_id' => $item->id,
                'item_name' => "Book $i", 'quantity' => 1, 'from_location' => null,
                'to_location' => 'Home', 'method' => 'move',
            ]);
        }
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/inventory/moves')->assertOk()
            ->assertJsonCount(15, 'data')->assertJsonPath('meta.total', 16)->assertJsonPath('data.0.item_name', 'Book 16');
        $this->withToken($token)->getJson('/api/v1/inventory/moves?page=2')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item_name', 'Book 1');
        $this->withToken($token)->getJson('/api/v1/inventory/moves?page=0')->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->actingAs($user)->get('/inventory/moves?page=2')->assertOk()->assertSee('Book 1')->assertDontSee('Book 16');
    }
}
