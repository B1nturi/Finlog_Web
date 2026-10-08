<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\TransactionTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SaaSTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TransactionTypeSeeder::class);
        $this->seed(MenuSeeder::class);
        $this->seed(PlanSeeder::class);
    }

    public function test_new_user_gets_assigned_free_plan_on_registration(): void
    {
        $response = $this->post('/register', [
            'name' => 'SaaS User',
            'email' => 'saas@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'saas@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Free', $user->currentPlan()->name);
        $this->assertTrue($user->subscriptions()->exists());
    }

    public function test_user_can_view_subscription_page(): void
    {
        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();
        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        $response = $this->actingAs($user)->get('/subscription');

        $response->assertStatus(200);
        $response->assertSee('Subscription & Plans');
        $response->assertSee('Free');
        $response->assertSee('Pro');
        $response->assertSee('Enterprise');
    }

    public function test_user_can_request_upgrade_which_becomes_pending(): void
    {
        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();
        $proPlan = Plan::where('slug', 'pro')->first();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        $response = $this->actingAs($user)->post('/subscription/change', [
            'plan_id' => $proPlan->id,
        ]);

        $response->assertRedirect(route('subscription.index'));
        $response->assertSessionHas('status');

        $sub = $user->subscription()->first();
        $this->assertEquals('pending', $sub->status);
        $this->assertEquals($proPlan->id, $sub->requested_plan_id);
    }

    public function test_admin_can_approve_pending_subscription(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['is_admin' => false]);
        $freePlan = Plan::where('slug', 'free')->first();
        $proPlan = Plan::where('slug', 'pro')->first();

        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'requested_plan_id' => $proPlan->id,
            'status' => 'pending',
        ]);

        // Non-admin cannot approve
        $this->actingAs($user)->post(route('admin.subscriptions.approve', $sub))
            ->assertStatus(403);

        // Admin approves
        $response = $this->actingAs($admin)->post(route('admin.subscriptions.approve', $sub), [
            'admin_notes' => 'Approved manually',
        ]);

        $response->assertRedirect(route('admin.subscriptions.index'));
        $sub->refresh();

        $this->assertEquals('active', $sub->status);
        $this->assertEquals($proPlan->id, $sub->plan_id);
        $this->assertNull($sub->requested_plan_id);
        $this->assertEquals($admin->id, $sub->approved_by);
        $this->assertNotNull($sub->approved_at);
    }

    public function test_admin_can_reject_pending_subscription(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['is_admin' => false]);
        $freePlan = Plan::where('slug', 'free')->first();
        $proPlan = Plan::where('slug', 'pro')->first();

        $sub = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'requested_plan_id' => $proPlan->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.subscriptions.reject', $sub), [
            'admin_notes' => 'Rejected due to missing info',
        ]);

        $response->assertRedirect(route('admin.subscriptions.index'));
        $sub->refresh();

        $this->assertNull($sub->requested_plan_id);
        $this->assertEquals('active', $sub->status);
        $this->assertEquals($freePlan->id, $sub->plan_id);
        $this->assertStringContainsString('Rejected due to missing info', $sub->admin_notes);
    }

    public function test_admin_can_directly_assign_plan_to_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['is_admin' => false]);
        $enterprisePlan = Plan::where('slug', 'enterprise')->first();

        $response = $this->actingAs($admin)->post(route('admin.subscriptions.assign', $user), [
            'plan_id' => $enterprisePlan->id,
            'admin_notes' => 'VIP partner assignment',
        ]);

        $response->assertRedirect(route('admin.subscriptions.index'));

        $sub = $user->subscription()->first();
        $this->assertEquals('active', $sub->status);
        $this->assertEquals($enterprisePlan->id, $sub->plan_id);
        $this->assertEquals($admin->id, $sub->approved_by);
    }

    public function test_admin_can_create_new_plan(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['is_admin' => false]);

        // Non-admin blocked
        $this->actingAs($user)->post(route('admin.plans.store'), [
            'name' => 'Student Plan',
            'price' => 500,
            'billing_interval' => 'month',
        ])->assertStatus(403);

        // Admin creates
        $response = $this->actingAs($admin)->post(route('admin.plans.store'), [
            'name' => 'Student Plan',
            'price' => 500,
            'billing_interval' => 'month',
            'description' => 'For academic students',
            'max_accounts' => 5,
            'max_transactions_per_month' => 200,
            'features_text' => "5 Accounts\n200 Transactions\nStudent Discount",
            'has_attachments' => 1,
            'has_export_import' => 1,
        ]);

        $response->assertRedirect(route('admin.plans.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('plans', [
            'name' => 'Student Plan',
            'price' => 500.00,
            'max_accounts' => 5,
        ]);
    }

    public function test_admin_can_update_and_remove_plan(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $plan = Plan::create([
            'name' => 'Custom Trial',
            'slug' => 'custom-trial',
            'price' => 250,
            'billing_interval' => 'month',
            'max_accounts' => 4,
            'is_active' => true,
        ]);

        // Update
        $response = $this->actingAs($admin)->put(route('admin.plans.update', $plan), [
            'name' => 'Custom Trial Updated',
            'price' => 300,
            'billing_interval' => 'month',
            'max_accounts' => 6,
        ]);

        $response->assertRedirect(route('admin.plans.index'));
        $plan->refresh();
        $this->assertEquals('Custom Trial Updated', $plan->name);
        $this->assertEquals(300.00, $plan->price);

        // Delete
        $deleteResponse = $this->actingAs($admin)->delete(route('admin.plans.destroy', $plan));
        $deleteResponse->assertRedirect(route('admin.plans.index'));
        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_account_creation_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        Account::create(['user_id' => $user->id, 'name' => 'Acc 1']);
        Account::create(['user_id' => $user->id, 'name' => 'Acc 2']);
        Account::create(['user_id' => $user->id, 'name' => 'Acc 3']);

        $response = $this->actingAs($user)->post('/accounts', [
            'name' => 'Acc 4',
        ]);

        $response->assertRedirect(route('accounts.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('accounts', ['name' => 'Acc 4']);
    }

    public function test_contact_creation_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        for ($i = 1; $i <= 10; $i++) {
            Contact::create(['user_id' => $user->id, 'name' => "Contact $i", 'contact_type' => 'person']);
        }

        $response = $this->actingAs($user)->post('/contacts', [
            'name' => 'Contact 11',
            'contact_type' => 'person',
        ]);

        $response->assertRedirect(route('contacts.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('contacts', ['name' => 'Contact 11']);
    }

    public function test_category_creation_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        for ($i = 1; $i <= 15; $i++) {
            Category::create(['user_id' => $user->id, 'name' => "Cat $i", 'type' => 'Expense']);
        }

        $response = $this->actingAs($user)->post('/categories', [
            'name' => 'Cat 16',
            'type' => 'Expense',
        ]);

        $response->assertRedirect(route('categories.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('categories', ['name' => 'Cat 16']);
    }

    public function test_attachment_upload_is_blocked_for_free_users(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $freePlan = Plan::where('slug', 'free')->first();

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $freePlan->id,
            'status' => 'active',
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
        ]);

        $account = Account::create(['user_id' => $user->id, 'name' => 'Bank']);
        $type = TransactionType::where('name', 'Expense')->first();

        $file = UploadedFile::fake()->create('receipt.pdf', 100);

        $response = $this->actingAs($user)->post('/transactions', [
            'transaction_type_id' => $type->id,
            'account_id' => $account->id,
            'amount' => 50,
            'transaction_date' => now()->format('Y-m-d'),
            'attachment' => $file,
        ]);

        $response->assertRedirect(route('transactions.index'));
        $response->assertSessionHas('error');
    }
    public function test_admin_can_view_plans_index_page_with_modals(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get(route('admin.plans.index'));
        $response->assertStatus(200);
        $response->assertSee('create-plan-modal');
        $response->assertSee('edit-plan-modal');
        $response->assertSee('delete-plan-modal');
        $response->assertSee('openEditModal');
        $response->assertSee('openDeleteModal');
    }

    public function test_admin_can_view_subscriptions_index_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $response = $this->actingAs($admin)->get(route('admin.subscriptions.index'));
        $response->assertStatus(200);
        $response->assertSee('Subscription Approval');
    }
}