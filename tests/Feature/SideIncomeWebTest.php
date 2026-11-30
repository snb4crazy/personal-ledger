<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SideIncomeWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_sign_in_and_sign_out_with_existing_account(): void
    {
        User::factory()->create(['email' => 'test@example.com', 'password' => 'password123']);
        $this->get('/side-incomes')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->post('/login', ['email' => 'TEST@example.com', 'password' => 'password123'])
            ->assertRedirect('/side-incomes');
        $this->get('/side-incomes')->assertOk()->assertSee('No entries yet.');
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/side-incomes')->assertRedirect('/login');
    }

    public function test_browser_can_create_edit_and_delete_and_cannot_access_other_users_entries(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);
        $this->get('/side-incomes/create')->assertOk();
        $this->post('/side-incomes', [
            'amount' => '25.00', 'currency' => 'EUR', 'status' => 'expected', 'type' => 'gift_card',
            'institution' => 'Example', 'description' => '<script>alert(1)</script>', 'evidence_url' => 'https://example.com/mail',
        ])->assertRedirect('/side-incomes');
        $id = $user->sideIncomes()->firstOrFail()->id;
        $this->get('/side-incomes')->assertOk()->assertSee('25.00 EUR')
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->get("/side-incomes/$id/edit")->assertOk()->assertSee('25.00');
        $this->patch("/side-incomes/$id", [
            'amount' => '25.00', 'currency' => 'EUR', 'status' => 'received', 'type' => 'gift_card',
            'received_on' => '2026-11-30',
        ])->assertRedirect('/side-incomes');
        $this->get('/side-incomes')->assertSee('2026-11-30');
        $this->get('/side-incomes?status=received&currency=EUR&from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertSee('25.00 EUR');
        $this->get('/side-incomes?status=expected')->assertOk()->assertDontSee('25.00 EUR');
        $this->actingAs($other);
        $this->get("/side-incomes/$id/edit")->assertNotFound();
        $this->patch("/side-incomes/$id", [])->assertNotFound();
        $this->delete("/side-incomes/$id")->assertNotFound();
        $this->actingAs($user);
        $this->delete("/side-incomes/$id")->assertRedirect('/side-incomes');
        $this->assertDatabaseMissing('side_incomes', ['id' => $id]);
    }

    public function test_browser_validation_displays_errors(): void
    {
        $this->actingAs(User::factory()->create());
        $this->from('/side-incomes/create')->post('/side-incomes', [
            'amount' => '1.00', 'currency' => 'EUR', 'status' => 'received', 'type' => 'check',
            'evidence_url' => 'http://example.com',
        ])->assertRedirect('/side-incomes/create')->assertSessionHasErrors(['received_on', 'evidence_url']);
    }

    public function test_browser_login_rejects_bad_credentials_and_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'test@example.com', 'password' => 'password123']);
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => 'test@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'test@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
        $this->assertGuest();
    }
}
