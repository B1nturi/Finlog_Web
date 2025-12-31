<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These routes are loaded by the RouteServiceProvider and assigned to the "api" middleware group.
| Prefix: /api
|
*/

// Public Test Route
Route::get('/', function () {
    return response()->json(['message' => 'Welcome to the FinLog API', 'status' => 'connected']);
});

// Protected Routes
// Uses 'auth:sanctum' for token authentication. Change to 'auth' if using session/web auth.
Route::middleware(['auth:sanctum'])->group(function () {

    // Get Current User
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Dashboard Data
    Route::get('/dashboard', DashboardController::class)->name('api.dashboard');

    // Resources
    // apiResource automatically excludes 'create' and 'edit' routes
    Route::apiResource('accounts', AccountController::class);
    Route::apiResource('categories', CategoriesController::class);
    Route::apiResource('transactions', TransactionController::class);
    Route::apiResource('transfers', TransferController::class);

    // Profile Management
    Route::prefix('profile')->name('api.profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('show'); // Typically 'show' for API, mapping to 'edit' logic if it fetches data
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
    });
});