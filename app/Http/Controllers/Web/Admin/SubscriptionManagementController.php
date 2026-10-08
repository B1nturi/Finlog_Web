<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionManagementController extends Controller
{
    /**
     * Display a listing of all subscriptions with approval queues.
     */
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'all');
        $search = trim((string) $request->input('search', ''));

        $query = Subscription::with(['user', 'plan', 'requestedPlan', 'approver'])
            ->orderByRaw("CASE WHEN status = 'pending' OR requested_plan_id IS NOT NULL THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc');

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($tab === 'pending') {
            $query->where(function ($q) {
                $q->where('status', 'pending')
                  ->orWhereNotNull('requested_plan_id');
            });
        } elseif ($tab === 'active') {
            $query->where('status', 'active');
        } elseif ($tab === 'canceled') {
            $query->where('status', 'canceled');
        } elseif ($tab === 'rejected') {
            $query->where('status', 'rejected');
        }

        $subscriptions = $query->paginate(15)->withQueryString();

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        $stats = [
            'pending_count' => Subscription::where('status', 'pending')->orWhereNotNull('requested_plan_id')->count(),
            'active_count' => Subscription::where('status', 'active')->count(),
            'total_users' => User::count(),
            'paid_count' => Subscription::where('status', 'active')->whereHas('plan', fn ($q) => $q->where('price', '>', 0))->count(),
        ];

        return view('admin.subscriptions.index', compact('subscriptions', 'plans', 'stats', 'tab', 'search'));
    }

    /**
     * Approve a pending subscription or upgrade request.
     */
    public function approve(Request $request, Subscription $subscription)
    {
        $targetPlanId = $subscription->requested_plan_id ?? $subscription->plan_id;
        $plan = Plan::findOrFail($targetPlanId);

        $subscription->update([
            'plan_id' => $plan->id,
            'requested_plan_id' => null,
            'status' => 'active',
            'approved_by' => Auth::id(),
            'approved_at' => Carbon::now(),
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
            'canceled_at' => null,
            'admin_notes' => $request->input('admin_notes', 'Approved by admin on ' . Carbon::now()->toFormattedDateString()),
        ]);

        return redirect()->route('admin.subscriptions.index')
            ->with('status', "Subscription for {$subscription->user->name} has been approved and activated on the {$plan->name} plan.");
    }

    /**
     * Reject a pending subscription or upgrade request.
     */
    public function reject(Request $request, Subscription $subscription)
    {
        $note = $request->input('admin_notes', 'Request rejected by admin on ' . Carbon::now()->toFormattedDateString());

        // Revert to active on current plan if valid, or mark rejected
        $newStatus = ($subscription->plan && $subscription->plan->isFree()) ? 'active' : 'rejected';

        $subscription->update([
            'requested_plan_id' => null,
            'status' => $newStatus,
            'admin_notes' => $note,
        ]);

        return redirect()->route('admin.subscriptions.index')
            ->with('status', "Subscription request for {$subscription->user->name} was rejected.");
    }

    /**
     * Manually assign any plan to a user.
     */
    public function assignPlan(Request $request, User $user)
    {
        $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        $subscription = $user->subscription()->first();

        $data = [
            'plan_id' => $plan->id,
            'requested_plan_id' => null,
            'status' => 'active',
            'approved_by' => Auth::id(),
            'approved_at' => Carbon::now(),
            'current_period_start' => Carbon::now(),
            'current_period_end' => Carbon::now()->addMonth(),
            'canceled_at' => null,
            'admin_notes' => $request->input('admin_notes', 'Manually assigned by admin ' . Auth::user()->name),
        ];

        if ($subscription) {
            $subscription->update($data);
        } else {
            $data['user_id'] = $user->id;
            Subscription::create($data);
        }

        return redirect()->route('admin.subscriptions.index')
            ->with('status', "Successfully assigned the {$plan->name} plan to {$user->name}.");
    }
}