<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index()
    {
        // Fetch categories, usually common to the system or per user?
        // Assuming categories are global based on your schema (no user_id), 
        // but often they are distinct. I will just fetch all for now.
        $categories = Category::where('user_id', Auth::id())->orderBy('created_at', 'desc')->paginate(10);
        $parentCategories = Category::where('user_id', Auth::id())
            ->where('can_be_parent', true)
            ->orderBy('name')
            ->get();

        return view('categories.index', compact('categories', 'parentCategories'));
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'name')
                    ->where('type', $request->type)
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at'),
            ],

            'type' => ['required', Rule::in(['Income', 'Expense'])],
            'can_be_parent' => ['sometimes', 'boolean'],
            
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('user_id', Auth::id()),
            ],
        ]);

        $parent = !empty($validated['parent_id'])
            ? Category::where('user_id', Auth::id())->findOrFail($validated['parent_id'])
            : null;
        if ($parent && ($parent->type !== $validated['type'] || !$parent->can_be_parent)) {
            return back()->withErrors(['parent_id' => 'The parent must allow children and have the same category type.'])->withInput();
        }
        $validated['can_be_parent'] = $request->boolean('can_be_parent');

        // Attach the authenticated user's ID
        $validated['user_id'] = Auth::id();

        Category::create($validated);

        return redirect()->route('categories.index')
            ->with('status', 'Category created successfully!');
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Category $category)
    {
        // 1. Authorization: Ensure the user owns this category
        if ($category->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // 2. Validation
        $validated = $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'name')
                    ->ignore($category->id)
                    ->where('type', $request->type)
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'type' => ['required', Rule::in(['Income', 'Expense'])],
            'can_be_parent' => ['sometimes', 'boolean'],
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('user_id', Auth::id()),
                Rule::notIn([$category->id]),
            ],
        ]);

        $parent = !empty($validated['parent_id'])
            ? Category::where('user_id', Auth::id())->findOrFail($validated['parent_id'])
            : null;
        if ($parent && ($parent->type !== $validated['type'] || !$parent->can_be_parent)) {
            return back()->withErrors(['parent_id' => 'The parent must allow children and have the same category type.'])->withInput();
        }
        if ($category->children()->exists() && (!$request->boolean('can_be_parent') || $category->type !== $validated['type'])) {
            return back()->withErrors(['can_be_parent' => 'A category with children must remain a parent of the same type.'])->withInput();
        }
        $validated['can_be_parent'] = $request->boolean('can_be_parent');

        // 3. Update the category using the validated array directly
        $category->update($validated);

        // 4. Redirect with success message
        return redirect()->route('categories.index')
            ->with('status', 'Category updated successfully!');
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Category $category)
    {
        // 1. Authorization: Ensure the user owns this category
        if ($category->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        // 2. Handle subcategories (Children)
        // Since this model uses SoftDeletes, deleting the parent will leave children orphaned.
        // Uncomment the line below if you want to soft-delete all children when the parent is deleted:
        // $category->children()->delete();
        
        // Alternatively, if you want to keep the children but move them to the root level:
        $category->children()->update(['parent_id' => null]);

        // 3. Soft delete the category itself
        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Category deleted successfully!');
    }
}
