<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SideIncomeTest extends TestCase
{
    use RefreshDatabase;

    private function authenticate(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($user->createToken('test')->plainTextToken);
    }

    public function test_create_update_list_and_delete_income(): void
    {
        $this->authenticate(User::factory()->create());
        $id = $this->postJson('/api/v1/side-incomes', [
            'amount' => '9999999999.99', 'currency' => 'USD', 'status' => 'expected',
            'type' => 'gift_card', 'institution' => 'Example', 'description' => 'Survey reward',
            'evidence_url' => 'https://mail.example.com/message/123', 'notes' => 'Keep for records',
        ])->assertCreated()->assertJsonPath('data.amount', '9999999999.99')
            ->assertJsonPath('data.received_on', null)->assertJsonMissingPath('data.user_id')->json('data.id');
        $this->getJson("/api/v1/side-incomes/$id")->assertOk()
            ->assertJsonPath('data.institution', 'Example')->assertJsonPath('data.type', 'gift_card');
        $this->patchJson("/api/v1/side-incomes/$id", [
            'status' => 'received', 'received_on' => '2026-11-30', 'amount' => '0.01', 'notes' => null,
        ])->assertOk()->assertJsonPath('data.amount', '0.01')
            ->assertJsonPath('data.received_on', '2026-11-30')->assertJsonPath('data.notes', null);
        $this->getJson('/api/v1/side-incomes?status=received&currency=USD&from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->deleteJson("/api/v1/side-incomes/$id")->assertNoContent();
        $this->getJson("/api/v1/side-incomes/$id")->assertNotFound();
    }

    public function test_validation_and_status_transitions(): void
    {
        $this->authenticate(User::factory()->create());
        $this->postJson('/api/v1/side-incomes', [
            'amount' => '0.00', 'currency' => 'JPY', 'status' => 'received', 'type' => 'unknown',
            'evidence_url' => 'javascript:alert(1)',
        ])->assertUnprocessable()->assertJsonValidationErrors(['amount', 'currency', 'type', 'received_on', 'evidence_url']);
        $this->postJson('/api/v1/side-incomes', [
            'amount' => '1.00', 'currency' => 'EUR', 'status' => 'expected', 'type' => 'check',
            'received_on' => '2026-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('received_on');
        $id = $this->postJson('/api/v1/side-incomes', [
            'amount' => '1.00', 'currency' => 'EUR', 'status' => 'expected', 'type' => 'check',
        ])->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/side-incomes/$id", ['status' => 'received'])
            ->assertUnprocessable()->assertJsonValidationErrors('received_on');
        $this->patchJson("/api/v1/side-incomes/$id", ['status' => 'received', 'received_on' => '2026-02-30'])
            ->assertUnprocessable()->assertJsonValidationErrors('received_on');
        $this->patchJson("/api/v1/side-incomes/$id", ['status' => 'received', 'received_on' => '2026-02-28'])->assertOk();
        $this->patchJson("/api/v1/side-incomes/$id", ['status' => 'expected'])
            ->assertUnprocessable()->assertJsonValidationErrors('received_on');
        $this->patchJson("/api/v1/side-incomes/$id", ['status' => 'expected', 'received_on' => null])->assertOk();
        $this->getJson('/api/v1/side-incomes?from=2026-12-31&to=2026-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        foreach (['1', '1.0', '01.00', '-1.00', '10000000000.00', '1.001'] as $amount) {
            $this->patchJson("/api/v1/side-incomes/$id", ['amount' => $amount])
                ->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
    }

    public function test_ownership_authentication_and_pagination(): void
    {
        $this->getJson('/api/v1/side-incomes')->assertUnauthorized();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->authenticate($owner);
        for ($i = 0; $i < 16; $i++) {
            $id = $this->postJson('/api/v1/side-incomes', [
                'amount' => '2.00', 'currency' => 'EUR', 'status' => 'expected', 'type' => 'other',
            ])->assertCreated()->json('data.id');
        }
        $this->getJson('/api/v1/side-incomes')->assertJsonPath('meta.total', 16)->assertJsonCount(15, 'data')
            ->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/side-incomes?page=2')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/side-incomes?from=2026-01-01')->assertJsonPath('meta.total', 0);
        $this->authenticate($other);
        $this->getJson('/api/v1/side-incomes')->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/side-incomes/$id")->assertNotFound();
        $this->patchJson("/api/v1/side-incomes/$id", ['amount' => '5.00'])->assertNotFound();
        $this->deleteJson("/api/v1/side-incomes/$id")->assertNotFound();
    }
}
