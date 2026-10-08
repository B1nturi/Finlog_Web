<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\MenuSeeder;

class ImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MenuSeeder::class);
    }
    public function test_unified_import_export_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('import-export.index'));

        $response->assertStatus(200);
        $response->assertSee('Import & Export Hub', false);
        $response->assertSee('Import Data Spreadsheet', false);
        $response->assertSee('Export Data', false);
        $response->assertSee('All 7 Types & Rules', false);
        $response->assertSee('Income', false);
        $response->assertSee('Expense', false);
        $response->assertSee('Transfer', false);
        $response->assertSee('Borrow', false);
        $response->assertSee('Lend', false);
        $response->assertSee('Repay', false);
        $response->assertSee('Collect', false);
    }

    public function test_unified_template_download(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('import-export.template'));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    public function test_unified_export_download(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('import-export.export'));

        $response->assertStatus(200);
        $response->assertHeader('content-disposition');
    }

    public function test_transactions_screen_renders_without_import_modals(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('transactions.index'));

        $response->assertStatus(200);
        $response->assertDontSee('import-transactions-modal', false);
        $response->assertDontSee('quick-reference-guide-modal', false);
    }

    public function test_debt_loans_screen_renders_without_import_modals(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('debt-loans.index'));

        $response->assertStatus(200);
        $response->assertDontSee('import-debt-loans-modal', false);
        $response->assertDontSee('quick-reference-guide-modal', false);
    }
}