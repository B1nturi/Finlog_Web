<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\PlanLimitService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    /**
     * Display the subscription & plan pricing page with usage meters.
     */
    public function index(Request $request, PlanLimitService $planLimitService)
    {
        $user = $request->user();
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $currentSubscription = $user->subscription()->with(['plan', 'requestedPlan'])->first();
        $currentPlan = $user->currentPlan();
        $usage = $planLimitService->getUsage($user);

        return view('subscription.index', compact('plans', 'currentSubscription', 'currentPlan', 'usage'));
    }

    /**
     * Switch or request a new SaaS subscription plan.
     */
    public function change(Request $request)
    {
        $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
        ]);

        $user = $request->user();
        $plan = Plan::findOrFail($request->plan_id);
        $currentPlan = $user->currentPlan();
        $subscription = $user->subscription()->first();

        // If already on this active plan with no pending request
        if ($currentPlan->id === $plan->id && $subscription && $subscription->isActive() && is_null($subscription->requested_plan_id)) {
            return redirect()->route('subscription.index')
                ->with('status', 'You are already active on the ' . $plan->name . ' plan.');
        }

        // Free plan can be activated immediately without admin approval
        if ($plan->isFree()) {
            if ($subscription) {
                $subscription->update([
                    'plan_id' => $plan->id,
                    'requested_plan_id' => null,
                    'status' => 'active',
                    'approved_at' => Carbon::now(),
                    'current_period_start' => Carbon::now(),
                    'current_period_end' => Carbon::now()->addYear(),
                    'canceled_at' => null,
                ]);
            } else {
                Subscription::create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'requested_plan_id' => null,
                    'status' => 'active',
                    'approved_at' => Carbon::now(),
                    'current_period_start' => Carbon::now(),
                    'current_period_end' => Carbon::now()->addYear(),
                ]);
            }

            return redirect()->route('subscription.index')
                ->with('status', 'Your plan has been switched to the Free tier.');
        }

        // Paid plans require administrator approval (no payment method needed)
        if ($subscription) {
            $subscription->update([
                'requested_plan_id' => $plan->id,
                'status' => 'pending',
                'admin_notes' => 'User requested upgrade to ' . $plan->name . ' on ' . Carbon::now()->toFormattedDateString(),
            ]);
        } else {
            Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $currentPlan->id,
                'requested_plan_id' => $plan->id,
                'status' => 'pending',
                'admin_notes' => 'User requested upgrade to ' . $plan->name . ' on ' . Carbon::now()->toFormattedDateString(),
            ]);
        }

        return redirect()->route('subscription.index')
            ->with('status', "Your request for the {$plan->name} plan has been submitted! An administrator will review and approve your subscription shortly.");
    }

    /**
     * Cancel the active subscription.
     */
    public function cancel(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription()->first();

        if ($subscription && !$subscription->plan->isFree()) {
            $subscription->update([
                'canceled_at' => Carbon::now(),
                'status' => 'canceled',
                'requested_plan_id' => null,
            ]);

            return redirect()->route('subscription.index')
                ->with('status', 'Your subscription has been canceled. Your plan benefits remain active until the billing period ends.');
        }

        return redirect()->route('subscription.index')
            ->with('status', 'No paid subscription to cancel.');
    }

    /**
     * Resume a canceled subscription.
     */
    public function resume(Request $request)
    {
        $user = $request->user();
        $subscription = $user->subscription()->first();

        if ($subscription && $subscription->isCanceled()) {
            $subscription->update([
                'canceled_at' => null,
                'status' => 'active',
            ]);

            return redirect()->route('subscription.index')
                ->with('status', 'Your subscription has been resumed successfully.');
        }

        return redirect()->route('subscription.index')
            ->with('status', 'Subscription is already active.');
    }
}