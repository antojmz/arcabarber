<?php

use App\Http\Controllers\Admin\BarberController;
use App\Http\Controllers\Admin\CashClosingController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\MyProductionController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\TransactionController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::bind('barber', fn (string $value) => User::barbers()->findOrFail($value));

Route::get('dashboard', [PublicDashboardController::class, 'show'])->name('public.dashboard');
Route::post('dashboard/services', [PublicDashboardController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('public.services.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('panel', PanelController::class)->name('panel');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');

    Route::get('my/production', MyProductionController::class)->name('my.production');

    Route::middleware('role:admin')->group(function () {
        Route::get('transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
        Route::put('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
        Route::post('transactions/{transaction}/void', [TransactionController::class, 'void'])->name('transactions.void');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('barbers', BarberController::class)->except(['show', 'destroy']);
        Route::put('services/reorder', [ServiceController::class, 'reorder'])->name('services.reorder');
        Route::resource('services', ServiceController::class)->except('show');
        Route::post('services/{service}/restore', [ServiceController::class, 'restore'])->withTrashed()->name('services.restore');
        Route::put('payment-methods/reorder', [PaymentMethodController::class, 'reorder'])->name('payment-methods.reorder');
        Route::resource('payment-methods', PaymentMethodController::class)->except('show');
        Route::post('payment-methods/{payment_method}/restore', [PaymentMethodController::class, 'restore'])->withTrashed()->name('payment-methods.restore');
        Route::resource('promotions', PromotionController::class)->except('show');
        Route::post('promotions/{promotion}/restore', [PromotionController::class, 'restore'])->withTrashed()->name('promotions.restore');

        Route::get('reports/barber', [ReportController::class, 'barber'])->name('reports.barber');
        Route::get('reports/general', [ReportController::class, 'general'])->name('reports.general');

        Route::resource('closings', CashClosingController::class)->only(['index', 'store', 'show']);
        Route::post('closings/{closing}/mark-paid', [CashClosingController::class, 'markPaid'])->name('closings.mark-paid');
    });
});
