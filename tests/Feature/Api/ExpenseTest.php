<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_categories_and_contexts_are_owned_and_unique_per_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->authenticate($user);

        foreach (['categories', 'contexts'] as $group) {
            $id = $this->postJson("/api/v1/$group", ['name' => 'Home'])->assertCreated()->json('data.id');
            $this->postJson("/api/v1/$group", ['name' => 'Home'])->assertUnprocessable();
            $this->patchJson("/api/v1/$group/$id", ['name' => 'Travel'])->assertOk()->assertJsonPath('data.name', 'Travel');
            $this->getJson("/api/v1/$group")->assertOk()->assertJsonCount(1, 'data');
            $this->authenticate($other);
            $this->getJson("/api/v1/$group/$id")->assertNotFound();
            $this->patchJson("/api/v1/$group/$id", ['name' => 'Other'])->assertNotFound();
            $this->deleteJson("/api/v1/$group/$id")->assertNotFound();
            $this->postJson("/api/v1/$group", ['name' => 'Travel'])->assertCreated();
            $this->authenticate($user);
            $this->deleteJson("/api/v1/$group/$id")->assertNoContent();
        }
    }

    public function test_expense_crud_keeps_money_exact_and_prevents_deleting_groups_in_use(): void
    {
        $user = User::factory()->create();
        $this->authenticate($user);
        $category = $this->postJson('/api/v1/categories', ['name' => 'Food'])->json('data.id');
        $context = $this->postJson('/api/v1/contexts', ['name' => 'Home'])->json('data.id');
        $id = $this->postJson('/api/v1/expenses', [
            'amount' => '9999999999.99', 'currency' => 'EUR', 'purchased_on' => '2026-11-30',
            'category_id' => $category, 'context_id' => $context, 'note' => 'Groceries',
        ])->assertCreated()->assertJsonPath('data.amount', '9999999999.99')
            ->assertJsonPath('data.has_receipt', false)->json('data.id');

        $this->getJson("/api/v1/expenses/$id")->assertOk()->assertJsonPath('data.amount', '9999999999.99');
        $this->deleteJson("/api/v1/categories/$category")->assertStatus(409);
        $this->deleteJson("/api/v1/contexts/$context")->assertStatus(409);
        $this->patchJson("/api/v1/expenses/$id", ['amount' => '0.01', 'category_id' => null, 'context_id' => null])
            ->assertOk()->assertJsonPath('data.amount', '0.01')->assertJsonPath('data.note', 'Groceries');
        $this->deleteJson("/api/v1/categories/$category")->assertNoContent();
        $this->deleteJson("/api/v1/contexts/$context")->assertNoContent();
        $this->deleteJson("/api/v1/expenses/$id")->assertNoContent();
        $this->getJson("/api/v1/expenses/$id")->assertNotFound();
    }

    public function test_expense_validation_and_cross_user_access(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->authenticate($owner);
        $category = $this->postJson('/api/v1/categories', ['name' => 'Food'])->json('data.id');
        $context = $this->postJson('/api/v1/contexts', ['name' => 'Home'])->json('data.id');
        $expense = $this->postJson('/api/v1/expenses', [
            'amount' => '1.00', 'currency' => 'USD', 'purchased_on' => '2026-01-01',
        ])->json('data.id');
        $this->authenticate($other);
        $this->getJson("/api/v1/expenses/$expense")->assertNotFound();
        $this->patchJson("/api/v1/expenses/$expense", ['amount' => '2.00'])->assertNotFound();
        $this->deleteJson("/api/v1/expenses/$expense")->assertNotFound();
        $this->postJson('/api/v1/expenses', [
            'amount' => '0.00', 'currency' => 'JPY', 'purchased_on' => '2026-02-30',
            'category_id' => $category, 'context_id' => $context,
        ])->assertUnprocessable()->assertJsonValidationErrors(['amount', 'currency', 'purchased_on', 'category_id', 'context_id']);
        foreach (['1', '1.0', '01.00', '-1.00', '10000000000.00', '1.001'] as $amount) {
            $this->postJson('/api/v1/expenses', [
                'amount' => $amount, 'currency' => 'EUR', 'purchased_on' => '2026-01-01',
            ])->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
    }

    public function test_expense_list_paginates_filters_and_sorts_within_the_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->authenticate($owner);
        $context = $this->postJson('/api/v1/contexts', ['name' => 'Travel'])->json('data.id');
        for ($i = 0; $i < 16; $i++) {
            $this->postJson('/api/v1/expenses', [
                'amount' => '1.00', 'currency' => 'EUR', 'purchased_on' => '2026-01-01', 'context_id' => $context,
            ])->assertCreated();
        }
        $this->postJson('/api/v1/expenses', [
            'amount' => '2.00', 'currency' => 'EUR', 'purchased_on' => '2026-02-01',
        ])->assertCreated();
        $this->getJson('/api/v1/expenses')->assertOk()->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 17)->assertJsonPath('data.0.amount', '2.00');
        $this->getJson("/api/v1/expenses?context_id=$context&from=2026-01-01&to=2026-01-01")
            ->assertOk()->assertJsonPath('meta.total', 16)->assertJsonPath('data.0.id', 16);
        $this->getJson('/api/v1/expenses?page=2')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/expenses?to=2026-01-01')->assertOk()->assertJsonPath('meta.total', 16);
        $this->authenticate($other);
        $this->getJson('/api/v1/expenses')->assertOk()->assertJsonPath('meta.total', 0);
    }
}
