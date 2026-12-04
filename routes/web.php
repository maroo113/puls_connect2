<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\AdminOverviewController;
use App\Http\Controllers\Api\Admin\AdminPharmacyController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MedicineController;
use App\Http\Controllers\Api\MedicineSearchController;
use App\Http\Controllers\Api\PharmacyDashboardController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\SupplierDashboardController;
use App\Http\Controllers\Api\SupplyRequestController;
use App\Http\Controllers\SetLocaleController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('locale/{locale}', SetLocaleController::class)->name('locale.switch');

Route::prefix('api')->group(function (): void {
    // ---------- عام: متاح للزوار وكل الأدوار ----------
    Route::get('stats', StatsController::class)->name('api.stats');
    Route::get('medicines/search', MedicineSearchController::class)->name('api.medicines.search');

    Route::prefix('auth')->name('api.auth.')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
    });

    Route::middleware(['auth', 'active'])->group(function (): void {
        // ---------- الصيدلية ----------
        Route::middleware('role:pharmacy,admin')->group(function (): void {
            Route::get('pharmacy/dashboard', PharmacyDashboardController::class)->name('api.pharmacy.dashboard');
            Route::post('medicines', [MedicineController::class, 'store'])->name('api.medicines.store');
            Route::put('medicines/{medicine}', [MedicineController::class, 'update'])->name('api.medicines.update');
            Route::delete('medicines/{medicine}', [MedicineController::class, 'destroy'])->name('api.medicines.destroy');
            Route::post('supply-requests', [SupplyRequestController::class, 'store'])->name('api.supply-requests.store');
        });

        // ---------- شركة التوزيع ----------
        Route::middleware('role:supplier,admin')->group(function (): void {
            Route::get('supplier/dashboard', SupplierDashboardController::class)->name('api.supplier.dashboard');
            Route::patch('supply-requests/{supplyRequest}/status', [SupplyRequestController::class, 'updateStatus'])
                ->name('api.supply-requests.status');
        });

        // ---------- الإدارة ----------
        Route::prefix('admin')->name('api.admin.')->middleware('role:admin')->group(function (): void {
            Route::get('overview', AdminOverviewController::class)->name('overview');

            Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
            Route::patch('users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::patch('users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
            Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

            Route::get('pharmacies', [AdminPharmacyController::class, 'index'])->name('pharmacies.index');
            Route::post('pharmacies', [AdminPharmacyController::class, 'store'])->name('pharmacies.store');
            Route::delete('pharmacies/{pharmacy}', [AdminPharmacyController::class, 'destroy'])->name('pharmacies.destroy');
        });
    });
});
