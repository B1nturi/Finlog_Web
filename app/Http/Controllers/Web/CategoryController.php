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

        return view('categories.index', compact('categories'));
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
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at'),
            ],

            'type' => ['required', 'string', 'max:50'], 
            
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'uuid',
                Rule::exists('categories', 'id')->where('user_id', Auth::id()),
            ],
        ]);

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
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'type' => ['required', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'uuid', 
                // Ensure the parent exists and belongs to this user
                Rule::exists('categories', 'id')->where('user_id', Auth::id()),
                Rule::notIn([$category->id]),
            ],
        ]);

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
