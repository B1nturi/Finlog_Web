<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Categories;
use App\Models\TransactionType;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class CategoriesController extends Controller
{
    /**
     * Display a listing of the categories.
     */
    public function index()
    {
        $categories = Categories::where('user_id', Auth::id())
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
            'category_name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'category_name')
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at'),
            ],
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        $category = Categories::create([
            'user_id' => Auth::id(),
            'category_name' => $request->category_name,
            'transaction_type_id' => $request->transaction_type_id,
        ]);

        return response()->json([
            'message' => 'Category created successfully!',
            'category' => $category
        ], 201);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Categories $category)
    {
        if ($category->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'category_name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('categories', 'category_name')
                    ->ignore($category->id, 'id')
                    ->where('user_id', Auth::id())
                    ->whereNull('deleted_at')
            ],
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        $category->update($request->only('category_name', 'transaction_type_id'));

        return response()->json([
            'message' => 'Category updated successfully!',
            'category' => $category
        ]);
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Categories $category)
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