<?php

namespace App\Http\Controllers\Web;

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
        // Fetch categories, usually common to the system or per user?
        // Assuming categories are global based on your schema (no user_id), 
        // but often they are distinct. I will just fetch all for now.
        $categories = Categories::where('user_id', Auth::id())->orderBy('created_at', 'desc')->paginate(10);

        $transactionTypes = TransactionType::all();

        return view('categories.index', compact('categories', 'transactionTypes'));
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category_name' => ['required', 'string', 'max:255', 
                Rule::unique('categories', 'category_name')->where('user_id', Auth::id())->whereNull('deleted_at'),],
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        Categories::create([
            'user_id' => Auth::id(),
            'category_name' => $request->category_name,
            'transaction_type_id' => $request->transaction_type_id,
        ]);

        return redirect()->route('categories.index')
            ->with('status', 'Category created successfully!');
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, Categories $category)
    {
        if ($category->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'category_name' => [
                'required', 
                'string', 
                'max:255', 
                // Ignore current category ID for unique check using custom primary key
                Rule::unique('categories', 'category_name')->ignore($category->id, 'id')->where('user_id', Auth::id())->whereNull('deleted_at')
            ],
            'transaction_type_id' => 'required|exists:transaction_types,transaction_type_id',
        ]);

        $category->update($request->only('category_name', 'transaction_type_id'));

        return redirect()->route('categories.index')
            ->with('status', 'Category updated successfully!');
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Categories $category)
    {
        $category->delete();

        return redirect()->route('categories.index')
            ->with('status', 'Category deleted successfully!');
    }
}
