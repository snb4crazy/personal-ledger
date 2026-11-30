<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CurrencyTotals;
use App\Services\ExpenseReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    private function addExpense(User $user, array $attributes = []): void
    {
        $user->expenses()->create(array_merge([
            'amount_minor' => 100, 'currency' => 'EUR', 'purchased_on' => '2026-01-01',
            'note' => 'Report expense',
        ], $attributes));
    }

    public function test_report_routes_require_authentication(): void
    {
        $this->get('/reports/expenses')->assertRedirect('/login');
        $this->get('/reports/expenses/pdf')->assertRedirect('/login');
        $this->getJson('/api/v1/reports/expenses')->assertUnauthorized();
        $this->getJson('/api/v1/reports/expenses/pdf')->assertUnauthorized();
    }

    public function test_json_report_includes_all_owned_entries_and_exact_grouped_currency_totals(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food']);
        $context = $user->contexts()->create(['name' => 'Home']);
        for ($i = 0; $i < 16; $i++) {
            $this->addExpense($user, ['amount_minor' => 999999999999, 'category_id' => $category->id, 'context_id' => $context->id]);
        }
        $this->addExpense($user, ['currency' => 'USD', 'amount_minor' => 1, 'purchased_on' => '2026-12-31', 'category_id' => $category->id]);
        $this->addExpense($user, ['amount_minor' => 25, 'purchased_on' => '2026-12-31']);
        $this->addExpense($user, ['purchased_on' => '2025-12-31', 'note' => 'Before range']);
        $this->addExpense($user, ['purchased_on' => '2027-01-01', 'note' => 'After range']);
        $this->addExpense($other, ['note' => 'Private other expense']);
        $token = $user->createToken('test')->plainTextToken;
        $response = $this->withToken($token)->getJson('/api/v1/reports/expenses?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(18, 'entries')->assertJsonCount(2, 'by_category')->assertJsonCount(2, 'by_context')
            ->assertJsonPath('totals.EUR', '160000000000.09')->assertJsonPath('totals.USD', '0.01')
            ->assertJsonPath('by_category.0.id', $category->id)->assertJsonPath('by_category.0.name', 'Food')
            ->assertJsonPath('by_category.0.totals.EUR', '159999999999.84')
            ->assertJsonPath('by_category.0.totals.USD', '0.01')
            ->assertJsonPath('by_category.1.id', null)->assertJsonPath('by_category.1.name', null)
            ->assertJsonPath('by_category.1.totals.EUR', '0.25')
            ->assertJsonPath('by_context.0.name', 'Home')->assertJsonPath('by_context.0.totals.EUR', '159999999999.84')
            ->assertJsonPath('by_context.1.id', null)->assertJsonPath('by_context.1.totals.USD', '0.01')
            ->assertJsonPath('by_context.1.totals.EUR', '0.25')
            ->assertJsonPath('entries.0.purchased_on', '2026-01-01')->assertJsonPath('entries.17.purchased_on', '2026-12-31')
            ->assertDontSee('Before range')->assertDontSee('After range')->assertDontSee('Private other expense');
        $this->assertIsObject(json_decode($response->getContent())->totals);
        $this->assertArrayNotHasKey('receipt_path', $response->json('entries.0'));
    }

    public function test_defaults_empty_results_and_invalid_dates(): void
    {
        $this->travelTo(now()->setDate(2026, 8, 20)->startOfDay());
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        $response = $this->withToken($token)->getJson('/api/v1/reports/expenses')
            ->assertOk()->assertJsonPath('from', '2026-01-01')->assertJsonPath('to', '2026-08-20')
            ->assertJsonCount(0, 'entries')->assertJsonCount(0, 'by_category')->assertJsonCount(0, 'by_context');
        $this->assertSame('{}', json_encode(json_decode($response->getContent())->totals));
        foreach (['from=2026-02-30' => 'from', 'from=' => 'from', 'to=' => 'to',
            'from=2026-12-31&to=2026-01-01' => 'to', 'from=2026-12-31' => 'to'] as $query => $field) {
            $this->withToken($token)->getJson('/api/v1/reports/expenses?'.$query)
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->withToken($token)->getJson('/api/v1/reports/expenses/pdf?from=2026-12-31&to=2026-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->actingAs($user)->from('/reports/expenses')->get('/reports/expenses?from=2026-12-31&to=2026-01-01')
            ->assertRedirect('/reports/expenses')->assertSessionHasErrors('to');
    }

    public function test_currency_totals_do_not_overflow_integer_sums(): void
    {
        $totals = new CurrencyTotals;
        $totals->add('EUR', PHP_INT_MAX);
        $totals->add('EUR', PHP_INT_MAX);

        $this->assertSame('184467440737095516.14', $totals->amounts()['EUR']);
    }

    public function test_web_and_pdf_render_the_same_owned_expenses_and_totals(): void
    {
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food & drink']);
        $context = $user->contexts()->create(['name' => 'Home']);
        $this->addExpense($user, ['category_id' => $category->id, 'context_id' => $context->id, 'note' => 'Own <entry>', 'amount_minor' => 1234]);
        $this->addExpense(User::factory()->create(), ['note' => 'Private other expense']);
        $this->actingAs($user);
        $this->get('/portal')->assertSee('Expense report');
        $this->get('/reports/expenses?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('EUR 12.34')->assertSee('Food &amp; drink', false)->assertSee('Home')
            ->assertSee('Own &lt;entry&gt;', false)->assertDontSee('Private other expense')
            ->assertSee('from=2026-01-01&amp;to=2026-12-31', false);
        $data = app(ExpenseReport::class)->build(
            Request::create('/reports/expenses', 'GET', ['from' => '2026-01-01', 'to' => '2026-12-31']),
            $user,
        );
        $this->view('reports.expenses-pdf', $data)->assertSee('EUR 12.34')
            ->assertSee('Food &amp; drink', false)->assertSee('Own &lt;entry&gt;', false)
            ->assertDontSee('Private other expense');
        $pdf = $this->get('/reports/expenses/pdf?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('phone')->plainTextToken;
        $apiPdf = $this->withToken($token)->get('/api/v1/reports/expenses/pdf?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('content-type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('%PDF-', $apiPdf->getContent());
    }
}
