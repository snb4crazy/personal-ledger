<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SideIncomeReportTest extends TestCase
{
    use RefreshDatabase;

    private function addIncome(User $user, array $attributes = []): void
    {
        $user->sideIncomes()->create(array_merge([
            'amount_minor' => 100,
            'currency' => 'EUR',
            'status' => 'received',
            'type' => 'check',
            'received_on' => '2026-01-01',
            'description' => 'Report entry',
        ], $attributes));
    }

    public function test_report_is_private_and_requires_authentication(): void
    {
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/reports/side-incomes')->assertRedirect('/login');
        $this->get('/reports/side-incomes/pdf')->assertRedirect('/login');
        $this->getJson('/api/v1/reports/side-incomes')->assertUnauthorized();
        $this->getJson('/api/v1/reports/side-incomes/pdf')->assertUnauthorized();
    }

    public function test_web_sign_in_opens_the_portal_by_default(): void
    {
        User::factory()->create(['email' => 'portal@example.com', 'password' => 'password123']);
        $this->post('/login', ['email' => 'portal@example.com', 'password' => 'password123'])
            ->assertRedirect('/portal');
    }

    public function test_json_report_has_all_owned_received_entries_in_range_and_exact_currency_totals(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        for ($i = 0; $i < 16; $i++) {
            $this->addIncome($user, ['amount_minor' => 999999999999, 'received_on' => '2026-01-01']);
        }
        $this->addIncome($user, ['currency' => 'USD', 'amount_minor' => 1, 'received_on' => '2026-12-31']);
        $this->addIncome($user, ['received_on' => '2027-01-01', 'description' => 'Outside period']);
        $this->addIncome($user, ['status' => 'expected', 'received_on' => null, 'description' => 'Expected']);
        $this->addIncome($other, ['description' => 'Other user']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/reports/side-incomes?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(17, 'entries')
            ->assertJsonPath('totals.EUR', '159999999999.84')
            ->assertJsonPath('totals.USD', '0.01')
            ->assertJsonPath('entries.0.received_on', '2026-01-01')
            ->assertJsonPath('entries.16.received_on', '2026-12-31')
            ->assertDontSee('Other user')->assertDontSee('Expected')->assertDontSee('Outside period');
    }

    public function test_default_dates_empty_results_and_invalid_ranges(): void
    {
        $this->travelTo(now()->setDate(2026, 8, 20)->startOfDay());
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/reports/side-incomes')
            ->assertOk()->assertJsonPath('from', '2026-01-01')->assertJsonPath('to', '2026-08-20')
            ->assertJsonPath('totals', [])->assertJsonCount(0, 'entries');
        $this->withToken($token)->getJson('/api/v1/reports/side-incomes?from=2026-02-30')
            ->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->withToken($token)->getJson('/api/v1/reports/side-incomes?from=2026-12-31&to=2026-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->withToken($token)->getJson('/api/v1/reports/side-incomes?from=')
            ->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->withToken($token)->getJson('/api/v1/reports/side-incomes/pdf?from=2026-12-31&to=2026-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_html_and_pdf_use_the_same_data_and_do_not_leak_other_users(): void
    {
        $user = User::factory()->create();
        $this->addIncome($user, ['description' => 'Own <entry>', 'amount_minor' => 1234]);
        $this->addIncome(User::factory()->create(), ['description' => 'Private other entry']);
        $this->actingAs($user);
        $this->get('/portal')->assertOk()->assertSee('Received income report');
        $this->get('/reports/side-incomes?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertSee('EUR 12.34')->assertSee('Own &lt;entry&gt;', false)
            ->assertDontSee('Private other entry');
        $pdf = $this->get('/reports/side-incomes/pdf?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('phone')->plainTextToken;
        $pdfApi = $this->withToken($token)->get('/api/v1/reports/side-incomes/pdf?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfApi->getContent());
    }
}
