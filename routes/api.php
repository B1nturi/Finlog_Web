<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

// Use the newly created API controllers instead of the Web controllers
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\CategoriesController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\MenuController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Test Route
Route::get('/', function () {
    return response()->json(['message' => 'Welcome to the FinLog API', 'status' => 'connected']);
});

// Authentication Route
Route::post('/login', function (Request $request) {
    $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['The provided credentials are incorrect.'],
        ]);
    }

    // Generate the Sanctum token
    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'user' => $user,
        'token' => $token,
    ]);
});

// Protected Routes (Requires Bearer Token)
Route::name('api.')->middleware(['auth:sanctum'])->group(function () {

    // Get Current User
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Dynamic Navigation Menus <-- Added Menu Route
    Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');

    // Dashboard Data
    Route::get('/dashboard', DashboardController::class)->name('api.dashboard');

    // Resources (Automatically wires up index, store, update, destroy)
    Route::apiResource('accounts', AccountController::class);
    Route::apiResource('categories', CategoriesController::class);
    Route::apiResource('transactions', TransactionController::class);
    Route::apiResource('transfers', TransferController::class);

    // Profile Management
    Route::prefix('profile')->name('api.profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('show');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
    
});