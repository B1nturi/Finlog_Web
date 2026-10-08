<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Services\PlanLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * Display a listing of the authenticated user's contacts.
     */
    public function index()
    {
        $contacts = Contact::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('contacts.index', compact('contacts'));
    }

    /**
     * Store a newly created contact in storage.
     */
    public function store(Request $request, PlanLimitService $planLimitService)
    {
        $user = $request->user();

        if (!$planLimitService->canCreateContact($user)) {
            $plan = $user->currentPlan();
            return redirect()->route('contacts.index')
                ->with('error', "You have reached the maximum limit of {$plan->max_contacts} contacts on the {$plan->name} plan. Upgrade to Pro or Enterprise to add more contacts.");
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_type' => ['required', 'string', Rule::in(['person', 'bank', 'business'])],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $validated['user_id'] = Auth::id();

        Contact::create($validated);

        return redirect()->route('contacts.index')
            ->with('status', 'Contact created successfully!');
    }

    /**
     * Update the specified contact in storage.
     */
    public function update(Request $request, Contact $contact)
    {
        // 1. Authorization: Ensure the user owns this contact
        if ($contact->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // 2. Validation
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_type' => ['required', 'string', Rule::in(['person', 'bank', 'business'])],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        // 3. Update
        $contact->update($validated);

        return redirect()->route('contacts.index')
            ->with('status', 'Contact updated successfully!');
    }

    /**
     * Remove the specified contact from storage.
     */
    public function destroy(Contact $contact)
    {
        // 1. Authorization: Ensure the user owns this contact
        if ($contact->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // 2. Soft delete the contact
        $contact->delete();

        return redirect()->route('contacts.index')
            ->with('status', 'Contact deleted successfully!');
    }
}