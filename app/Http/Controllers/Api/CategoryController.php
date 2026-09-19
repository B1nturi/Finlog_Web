<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\TransactionType;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index()
    {
        $categories = Category::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $transactionTypes = TransactionType::all();

        return response()->json([
            'categories' => $categories,
            'transactionTypes' => $transactionTypes
        ]);
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'name')
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::in(['Income', 'Expense'])],
            'can_be_parent' => ['sometimes', 'boolean'],
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', Auth::id())],
        ]);

        $category = Category::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'type' => $request->type,
            'can_be_parent' => $request->boolean('can_be_parent'),
            'parent_id' => $request->parent_id,
            'icon' => $request->icon,
        ]);

        return response()->json([
            'message' => 'Category created successfully!',
            'category' => $category
        ], 201);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Category $category)
    {
        if ($category->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'name')
                    ->ignore($category->id, 'id')
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'type' => ['required', Rule::in(['Income', 'Expense'])],
            'can_be_parent' => ['sometimes', 'boolean'],
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->where('user_id', Auth::id())],
        ]);

        $category->update([
            'name' => $request->name,
            'type' => $request->type,
            'can_be_parent' => $request->boolean('can_be_parent'),
            'parent_id' => $request->parent_id,
            'icon' => $request->icon,
        ]);

        return response()->json([
            'message' => 'Category updated successfully!',
            'category' => $category
        ]);
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Category $category)
    {
        // Added security check to prevent unauthorized deletion
        if ($category->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully!'
        ]);
    }
}