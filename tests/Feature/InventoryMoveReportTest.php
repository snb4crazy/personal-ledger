<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InventoryMoveReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryMoveReportTest extends TestCase
{
    use RefreshDatabase;

    private function addMove(User $user, array $attributes = []): void
    {
        DB::table('inventory_moves')->insert(array_merge([
            'user_id' => $user->id,
            'source_item_id' => 100,
            'destination_item_id' => 101,
            'item_name' => 'Book',
            'quantity' => 2,
            'from_location' => 'Home',
            'to_location' => 'Office',
            'method' => 'move',
            'created_at' => '2026-01-01 00:00:00',
        ], $attributes));
    }

    public function test_report_requires_authentication(): void
    {
        $this->get('/reports/inventory-moves')->assertRedirect('/login');
        $this->get('/reports/inventory-moves/pdf')->assertRedirect('/login');
        $this->getJson('/api/v1/reports/inventory-moves')->assertUnauthorized();
        $this->getJson('/api/v1/reports/inventory-moves/pdf')->assertUnauthorized();
    }

    public function test_inclusive_dates_all_entries_exact_counts_and_user_isolation(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 16; $i++) {
            $this->addMove($user);
        }
        $this->addMove($user, ['created_at' => '2026-12-31 23:59:59', 'quantity' => 3, 'method' => 'edit']);
        $this->addMove($user, ['created_at' => '2025-12-31 23:59:59', 'item_name' => 'Before range']);
        $this->addMove($user, ['created_at' => '2027-01-01 00:00:00', 'item_name' => 'After range']);
        $this->addMove(User::factory()->create(), ['item_name' => 'Other user']);
        $token = $user->createToken('phone')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/reports/inventory-moves?from=2026-01-01&to=2026-12-31')
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonCount(17, 'entries')->assertJsonPath('movement_count', 17)
            ->assertJsonPath('units_moved', '35')->assertJsonPath('entries.16.method', 'edit')
            ->assertJsonPath('entries.0.source_item_id', 100)
            ->assertJsonMissingPath('entries.0.user_id')
            ->assertDontSee('Before range')->assertDontSee('After range')->assertDontSee('Other user');
    }

    public function test_combined_filters_use_snapshots_and_include_unassigned(): void
    {
        $user = User::factory()->create();
        $this->addMove($user, ['item_name' => 'Book', 'from_location' => null, 'to_location' => 'Office', 'method' => 'edit']);
        $this->addMove($user, ['item_name' => 'Book', 'from_location' => 'Home', 'to_location' => null]);
        $this->addMove($user, ['item_name' => 'Other', 'from_location' => null, 'to_location' => 'Office', 'method' => 'edit']);
        $token = $user->createToken('phone')->plainTextToken;
        $base = '/api/v1/reports/inventory-moves?from=2026-01-01&to=2026-12-31';
        $this->withToken($token)->getJson($base.'&item_name=Book&from_unassigned=1&to_location=Office&method=edit')
            ->assertOk()->assertJsonCount(1, 'entries')->assertJsonPath('filters.from_unassigned', true)
            ->assertJsonPath('filters.item_name', 'Book')->assertJsonPath('entries.0.from_location', null);
        $this->withToken($token)->getJson($base.'&from_location=Home&to_unassigned=1&method=move')
            ->assertOk()->assertJsonCount(1, 'entries')->assertJsonPath('entries.0.to_location', null);
        $this->withToken($token)->getJson($base.'&from_unassigned=0')->assertOk()->assertJsonCount(3, 'entries');
        $this->withToken($token)->getJson($base.'&item_name=Missing')->assertOk()
            ->assertJsonCount(0, 'entries')->assertJsonPath('movement_count', 0)->assertJsonPath('units_moved', '0');
        $this->withToken($token)->getJson($base.'&item_name=&from_location=&to_location=&method=')
            ->assertOk()->assertJsonCount(3, 'entries');
    }

    public function test_default_dates_and_filter_validation(): void
    {
        $this->travelTo(now()->setDate(2026, 8, 20)->startOfDay());
        $token = User::factory()->create()->createToken('phone')->plainTextToken;
        $this->withToken($token)->getJson('/api/v1/reports/inventory-moves')->assertOk()
            ->assertJsonPath('from', '2026-01-01')->assertJsonPath('to', '2026-08-20');
        foreach ([
            'from=' => 'from', 'to=2026-02-30' => 'to', 'from=2026-12-31&to=2026-01-01' => 'to',
            'method=bad' => 'method', 'from_unassigned=yes' => 'from_unassigned',
            'to_unassigned=1&to_location=Home' => 'to_location', 'item_name[]=bad' => 'item_name',
            'from_unassigned=1&from_location=Home' => 'from_location',
        ] as $query => $field) {
            $this->withToken($token)->getJson('/api/v1/reports/inventory-moves?'.$query)
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->withToken($token)->getJson('/api/v1/reports/inventory-moves/pdf?method=bad')
            ->assertUnprocessable()->assertJsonValidationErrors('method');
    }

    public function test_html_and_pdf_show_same_filtered_data_and_safe_text(): void
    {
        $user = User::factory()->create();
        $this->addMove($user, ['item_name' => 'Book <one>', 'from_location' => null]);
        $this->addMove($user, ['item_name' => 'Excluded']);
        $this->addMove(User::factory()->create(), ['item_name' => 'Other private']);
        $this->actingAs($user);
        $query = 'from=2026-01-01&to=2026-12-31&from_unassigned=1&to_location=Office&method=move';
        $this->get('/portal')->assertSee('Inventory movement report');
        $this->get('/reports/inventory-moves?'.$query)
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Book &lt;one&gt;', false)->assertSee('Units moved across events: 2')
            ->assertSee('from_unassigned=1', false)->assertSee('to_location=Office', false)
            ->assertDontSee('Excluded')->assertDontSee('Other private');
        $this->from('/reports/inventory-moves')->get('/reports/inventory-moves?from_unassigned=1&from_location=Home')
            ->assertRedirect('/reports/inventory-moves')->assertSessionHasErrors('from_location');
        $data = app(InventoryMoveReport::class)->build(Request::create('/report?'.$query), $user);
        $this->view('reports.inventory-moves-pdf', $data)
            ->assertSee('Book &lt;one&gt;', false)->assertSee('Units moved across events: 2')
            ->assertSee('Unassigned')->assertSee('Office')->assertDontSee('Excluded');
        $response = $this->get('/reports/inventory-moves/pdf?'.$query)->assertOk()
            ->assertHeader('content-type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->app['auth']->forgetGuards();
        $response = $this->withToken($user->createToken('phone')->plainTextToken)
            ->get('/api/v1/reports/inventory-moves/pdf?'.$query)->assertOk()
            ->assertHeader('content-type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
