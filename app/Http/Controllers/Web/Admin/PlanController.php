<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    /**
     * Display a listing of all plans.
     */
    public function index()
    {
        $plans = Plan::withCount(['subscriptions' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order')
            ->get();

        return view('admin.plans.index', compact('plans'));
    }

    /**
     * Store a newly created plan in storage.
     */
    public function store(Request $request)
    {
        $slug = $request->filled('slug')
            ? Str::slug($request->slug)
            : Str::slug($request->name);

        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:plans,slug'],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_interval' => ['required', 'string', Rule::in(['month', 'year'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'max_accounts' => ['nullable', 'integer', 'min:0'],
            'max_transactions_per_month' => ['nullable', 'integer', 'min:0'],
            'max_contacts' => ['nullable', 'integer', 'min:0'],
            'max_categories' => ['nullable', 'integer', 'min:0'],
            'features_text' => ['nullable', 'string'],
            'has_export_import' => ['sometimes', 'boolean'],
            'has_attachments' => ['sometimes', 'boolean'],
            'has_advanced_analytics' => ['sometimes', 'boolean'],
            'badge_color' => ['nullable', 'string', 'max:50'],
            'is_popular' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $features = [];
        if ($request->filled('features_text')) {
            $features = array_values(array_filter(array_map('trim', explode("\n", (string)$request->input('features_text')))));
        }

        Plan::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'price' => $validated['price'],
            'billing_interval' => $validated['billing_interval'],
            'description' => $request->input('description'),
            'max_accounts' => $request->filled('max_accounts') ? (int) $request->input('max_accounts') : null,
            'max_transactions_per_month' => $request->filled('max_transactions_per_month') ? (int) $request->input('max_transactions_per_month') : null,
            'max_contacts' => $request->filled('max_contacts') ? (int) $request->input('max_contacts') : null,
            'max_categories' => $request->filled('max_categories') ? (int) $request->input('max_categories') : null,
            'has_export_import' => $request->boolean('has_export_import'),
            'has_attachments' => $request->boolean('has_attachments'),
            'has_advanced_analytics' => $request->boolean('has_advanced_analytics'),
            'badge_color' => $request->input('badge_color', 'indigo') ?: 'indigo',
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) $request->input('sort_order', 0),
            'features' => $features,
        ]);

        return redirect()->route('admin.plans.index')
            ->with('status', "Plan '{$validated['name']}' created successfully!");
    }

    /**
     * Update the specified plan in storage.
     */
    public function update(Request $request, Plan $plan)
    {
        $slug = $request->filled('slug')
            ? Str::slug($request->slug)
            : Str::slug($request->name);

        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('plans', 'slug')->ignore($plan->id)],
            'price' => ['required', 'numeric', 'min:0'],
            'billing_interval' => ['required', 'string', Rule::in(['month', 'year'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'max_accounts' => ['nullable', 'integer', 'min:0'],
            'max_transactions_per_month' => ['nullable', 'integer', 'min:0'],
            'max_contacts' => ['nullable', 'integer', 'min:0'],
            'max_categories' => ['nullable', 'integer', 'min:0'],
            'features_text' => ['nullable', 'string'],
            'has_export_import' => ['sometimes', 'boolean'],
            'has_attachments' => ['sometimes', 'boolean'],
            'has_advanced_analytics' => ['sometimes', 'boolean'],
            'badge_color' => ['nullable', 'string', 'max:50'],
            'is_popular' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $features = $plan->features ?? [];
        if ($request->has('features_text')) {
            $features = array_values(array_filter(array_map('trim', explode("\n", (string)$request->input('features_text')))));
        }

        $plan->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'price' => $validated['price'],
            'billing_interval' => $validated['billing_interval'],
            'description' => $request->input('description', $plan->description),
            'max_accounts' => $request->filled('max_accounts') ? (int) $request->input('max_accounts') : null,
            'max_transactions_per_month' => $request->filled('max_transactions_per_month') ? (int) $request->input('max_transactions_per_month') : null,
            'max_contacts' => $request->filled('max_contacts') ? (int) $request->input('max_contacts') : null,
            'max_categories' => $request->filled('max_categories') ? (int) $request->input('max_categories') : null,
            'has_export_import' => $request->has('has_export_import') ? $request->boolean('has_export_import') : $plan->has_export_import,
            'has_attachments' => $request->has('has_attachments') ? $request->boolean('has_attachments') : $plan->has_attachments,
            'has_advanced_analytics' => $request->has('has_advanced_analytics') ? $request->boolean('has_advanced_analytics') : $plan->has_advanced_analytics,
            'badge_color' => $request->input('badge_color', $plan->badge_color ?? 'indigo') ?: 'indigo',
            'is_popular' => $request->has('is_popular') ? $request->boolean('is_popular') : $plan->is_popular,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $plan->is_active,
            'sort_order' => (int) $request->input('sort_order', $plan->sort_order ?? 0),
            'features' => $features,
        ]);

        return redirect()->route('admin.plans.index')
            ->with('status', "Plan '{$plan->name}' updated successfully!");
    }

    /**
     * Remove the specified plan from storage.
     */
    public function destroy(Plan $plan)
    {
        $activeSubCount = $plan->subscriptions()->where('status', 'active')->count();

        if ($activeSubCount > 0) {
            $plan->update(['is_active' => false]);
            return redirect()->route('admin.plans.index')
                ->with('status', "Plan '{$plan->name}' cannot be deleted because {$activeSubCount} active subscriber(s) are linked to it. The plan was deactivated instead.");
        }

        $plan->subscriptions()->delete();
        $plan->delete();

        return redirect()->route('admin.plans.index')
            ->with('status', "Plan '{$plan->name}' was deleted successfully!");
    }
}