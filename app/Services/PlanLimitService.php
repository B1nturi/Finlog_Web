<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;

class PlanLimitService
{
    /**
     * Check if the user can create another account.
     */
    public function canCreateAccount(User $user): bool
    {
        $plan = $user->currentPlan();

        if ($plan->isUnlimited('max_accounts')) {
            return true;
        }

        $count = Account::where('user_id', $user->id)->count();

        return $count < $plan->max_accounts;
    }

    /**
     * Check if the user can record more transactions this month.
     */
    public function canCreateTransaction(User $user, int $count = 1): bool
    {
        $plan = $user->currentPlan();

        if ($plan->isUnlimited('max_transactions_per_month')) {
            return true;
        }

        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $currentCount = Transaction::where('user_id', $user->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();

        return ($currentCount + $count) <= $plan->max_transactions_per_month;
    }

    /**
     * Check if the user can create another contact.
     */
    public function canCreateContact(User $user): bool
    {
        $plan = $user->currentPlan();

        if ($plan->isUnlimited('max_contacts')) {
            return true;
        }

        $count = Contact::where('user_id', $user->id)->count();

        return $count < $plan->max_contacts;
    }

    /**
     * Check if the user can create another category.
     */
    public function canCreateCategory(User $user): bool
    {
        $plan = $user->currentPlan();

        if ($plan->isUnlimited('max_categories')) {
            return true;
        }

        $count = Category::where('user_id', $user->id)->count();

        return $count < $plan->max_categories;
    }

    /**
     * Check if receipt attachments are permitted on user's plan.
     */
    public function canUploadAttachment(User $user): bool
    {
        $plan = $user->currentPlan();
        return (bool) $plan->has_attachments;
    }

    /**
     * Check if export/import is permitted.
     */
    public function canExportImport(User $user): bool
    {
        $plan = $user->currentPlan();
        return (bool) $plan->has_export_import;
    }

    /**
     * Get a comprehensive usage overview for the user.
     */
    public function getUsage(User $user): array
    {
        $plan = $user->currentPlan();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        $accountCount = Account::where('user_id', $user->id)->count();
        $txCount = Transaction::where('user_id', $user->id)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();
        $contactCount = Contact::where('user_id', $user->id)->count();
        $categoryCount = Category::where('user_id', $user->id)->count();

        return [
            'plan' => $plan,
            'accounts' => [
                'used' => $accountCount,
                'max' => $plan->max_accounts,
                'unlimited' => $plan->isUnlimited('max_accounts'),
                'percentage' => $plan->isUnlimited('max_accounts') || empty($plan->max_accounts)
                    ? 0
                    : min(100, round(($accountCount / $plan->max_accounts) * 100)),
                'can_create' => $this->canCreateAccount($user),
            ],
            'transactions' => [
                'used' => $txCount,
                'max' => $plan->max_transactions_per_month,
                'unlimited' => $plan->isUnlimited('max_transactions_per_month'),
                'percentage' => $plan->isUnlimited('max_transactions_per_month') || empty($plan->max_transactions_per_month)
                    ? 0
                    : min(100, round(($txCount / $plan->max_transactions_per_month) * 100)),
                'can_create' => $this->canCreateTransaction($user),
            ],
            'contacts' => [
                'used' => $contactCount,
                'max' => $plan->max_contacts,
                'unlimited' => $plan->isUnlimited('max_contacts'),
                'percentage' => $plan->isUnlimited('max_contacts') || empty($plan->max_contacts)
                    ? 0
                    : min(100, round(($contactCount / $plan->max_contacts) * 100)),
                'can_create' => $this->canCreateContact($user),
            ],
            'categories' => [
                'used' => $categoryCount,
                'max' => $plan->max_categories,
                'unlimited' => $plan->isUnlimited('max_categories'),
                'percentage' => $plan->isUnlimited('max_categories') || empty($plan->max_categories)
                    ? 0
                    : min(100, round(($categoryCount / $plan->max_categories) * 100)),
                'can_create' => $this->canCreateCategory($user),
            ],
            'features' => [
                'attachments' => (bool) $plan->has_attachments,
                'export_import' => (bool) $plan->has_export_import,
                'advanced_analytics' => (bool) $plan->has_advanced_analytics,
            ],
        ];
    }
}
