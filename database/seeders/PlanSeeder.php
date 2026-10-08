<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $freePlan = Plan::updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Free',
                'price' => 0.00,
                'billing_interval' => 'month',
                'description' => 'Essential personal budgeting and finance tracking for individuals getting started.',
                'max_accounts' => 3,
                'max_transactions_per_month' => 50,
                'max_contacts' => 10,
                'max_categories' => 15,
                'has_export_import' => true,
                'has_attachments' => false,
                'has_advanced_analytics' => false,
                'badge_color' => 'gray',
                'is_popular' => false,
                'sort_order' => 1,
                'is_active' => true,
                'features' => [
                    'Up to 3 Bank/Cash Accounts',
                    '50 Transactions per Month',
                    'Up to 10 Debt/Loan Contacts',
                    'Income & Expense Categories',
                    'Data Import & Export (CSV/XLSX)',
                    'Standard Financial Dashboard',
                ],
            ]
        );

        $proPlan = Plan::updateOrCreate(
            ['slug' => 'pro'],
            [
                'name' => 'Pro',
                'price' => 9.99,
                'billing_interval' => 'month',
                'description' => 'Supercharge your personal and freelance finances with high limits and receipt scanning.',
                'max_accounts' => 15,
                'max_transactions_per_month' => 1000,
                'max_contacts' => 100,
                'max_categories' => 60,
                'has_export_import' => true,
                'has_attachments' => true,
                'has_advanced_analytics' => true,
                'badge_color' => 'indigo',
                'is_popular' => true,
                'sort_order' => 2,
                'is_active' => true,
                'features' => [
                    'Up to 15 Bank/Cash Accounts',
                    '1,000 Transactions per Month',
                    'Up to 100 Debt/Loan Contacts',
                    'Subcategories & Hierarchy',
                    'Receipt & Invoice Attachments',
                    'Advanced Cash Flow Analytics',
                    'Bulk Excel/CSV Import & Export',
                    'Priority Email Support',
                ],
            ]
        );

        Plan::updateOrCreate(
            ['slug' => 'enterprise'],
            [
                'name' => 'Enterprise',
                'price' => 29.99,
                'billing_interval' => 'month',
                'description' => 'Unlimited power for high-volume transactions, business bookkeeping, and wealth tracking.',
                'max_accounts' => null,
                'max_transactions_per_month' => null,
                'max_contacts' => null,
                'max_categories' => null,
                'has_export_import' => true,
                'has_attachments' => true,
                'has_advanced_analytics' => true,
                'badge_color' => 'amber',
                'is_popular' => false,
                'sort_order' => 3,
                'is_active' => true,
                'features' => [
                    'Unlimited Financial Accounts',
                    'Unlimited Monthly Transactions',
                    'Unlimited Debt/Loan Contacts',
                    'Unlimited Custom Categories',
                    'Unlimited Attachment Storage',
                    'Full Financial Health Analytics',
                    'Automated Backups & Reports',
                    '24/7 Priority Support',
                ],
            ]
        );

        // Make default test user admin
        $testUser = User::where('email', 'test@example.com')->first();
        if ($testUser) {
            $testUser->update(['is_admin' => true]);
        }

        // Assign free plan to users who do not have an active subscription
        $users = User::all();
        foreach ($users as $user) {
            if (!$user->subscriptions()->exists()) {
                Subscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $freePlan->id,
                    'status' => 'active',
                    'approved_at' => Carbon::now(),
                    'current_period_start' => Carbon::now(),
                    'current_period_end' => Carbon::now()->addYear(),
                ]);
            }
        }
    }
}