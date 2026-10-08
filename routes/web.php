<?php

use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\TransactionController;
use App\Http\Controllers\Web\DebtLoanController;
use App\Http\Controllers\Web\ImportExportController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Controllers\Web\Admin\SubscriptionManagementController;
use App\Http\Controllers\Web\Admin\PlanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('accounts', AccountController::class)->except(['create', 'edit', 'show'])->whereNumber('account');
    Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show'])->whereNumber('category');
    Route::resource('contacts', ContactController::class)->except(['create', 'edit', 'show'])->whereNumber('contact');

    // Legacy / Menu alias for Debt & Loans (MUST be defined before /transactions/{transaction})
    Route::get('/transactions/debt-loans', [DebtLoanController::class, 'index'])->name('transactions.debt-loans');

    // Standard Transactions (Income, Expense, Transfer ONLY)
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transactions/template', [TransactionController::class, 'template'])->name('transactions.template');
    Route::post('/transactions/import/preview', [TransactionController::class, 'previewImport'])->name('transactions.import.preview');
    Route::post('/transactions/import', [TransactionController::class, 'import'])->name('transactions.import');
    Route::get('/transactions/{transaction}/attachment', [TransactionController::class, 'attachment'])->whereNumber('transaction')->name('transactions.attachment');
    Route::resource('transactions', TransactionController::class)->except(['create', 'edit', 'show'])->whereNumber('transaction');

    // Debt & Loans (Borrow, Lend, Repay, Collect ONLY)
    Route::get('/debt-loans', [DebtLoanController::class, 'index'])->name('debt-loans.index');
    Route::get('/debt-loans/create', [DebtLoanController::class, 'create'])->name('debt-loans.create');
    Route::post('/debt-loans', [DebtLoanController::class, 'store'])->name('debt-loans.store');
    Route::put('/debt-loans/{transaction}', [DebtLoanController::class, 'update'])->whereNumber('transaction')->name('debt-loans.update');
    Route::delete('/debt-loans/{transaction}', [DebtLoanController::class, 'destroy'])->whereNumber('transaction')->name('debt-loans.destroy');
    Route::get('/debt-loans/export', [DebtLoanController::class, 'export'])->name('debt-loans.export');
    Route::get('/debt-loans/template', [DebtLoanController::class, 'template'])->name('debt-loans.template');
    Route::post('/debt-loans/import/preview', [DebtLoanController::class, 'previewImport'])->name('debt-loans.import.preview');
    Route::post('/debt-loans/import', [DebtLoanController::class, 'import'])->name('debt-loans.import');
    Route::get('/debt-loans/{transaction}/attachment', [DebtLoanController::class, 'attachment'])->whereNumber('transaction')->name('debt-loans.attachment');

    // Unified Import & Export Hub
    Route::get('/import-export', [ImportExportController::class, 'index'])->name('import-export.index');
    Route::get('/import-export/export', [ImportExportController::class, 'export'])->name('import-export.export');
    Route::get('/import-export/template', [ImportExportController::class, 'template'])->name('import-export.template');
    Route::post('/import-export/import/preview', [ImportExportController::class, 'previewImport'])->name('import-export.import.preview');
    Route::post('/import-export/import', [ImportExportController::class, 'import'])->name('import-export.import');

    // SaaS Subscription & Billing (User)
    Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
    Route::post('/subscription/change', [SubscriptionController::class, 'change'])->name('subscription.change');
    Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
    Route::post('/subscription/resume', [SubscriptionController::class, 'resume'])->name('subscription.resume');
});

// Admin Subscription & SaaS Management
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/subscriptions', [SubscriptionManagementController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/{subscription}/approve', [SubscriptionManagementController::class, 'approve'])->name('subscriptions.approve');
    Route::post('/subscriptions/{subscription}/reject', [SubscriptionManagementController::class, 'reject'])->name('subscriptions.reject');
    Route::post('/users/{user}/assign-plan', [SubscriptionManagementController::class, 'assignPlan'])->name('subscriptions.assign');

    // SaaS Plans CRUD Management
    Route::resource('plans', PlanController::class)->except(['create', 'show', 'edit']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';