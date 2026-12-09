<?php

declare(strict_types=1);

use App\Modules\AccessControl\Http\Controllers\UserPermissionController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Customers\Http\Controllers\CustomerController;
use App\Modules\Fleet\Http\Controllers\TruckController;
use App\Modules\Geography\Http\Controllers\RouteController;
use App\Modules\Logistics\Http\Controllers\PackageController;
use App\Modules\Logistics\Http\Controllers\PricingSettingController;
use App\Modules\Logistics\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public auth endpoints with brute-force rate limiting
    Route::prefix('auth')->middleware('throttle:auth-login')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    });

    // Protected routes: Signed Cookie -> Sanctum Guard -> PHP 8 #[Permission] Guard
    Route::middleware(['auth.cookie', 'auth:sanctum', 'throttle:api'])->group(function (): void {
        Route::prefix('auth')->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('auth.me');
            Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
        });

        // Routes protected via PHP 8 #[Permission(...)] attributes on controllers
        Route::middleware('permission')->group(function (): void {
            // Geography: Countries & Map Routes
            Route::get('/countries', [RouteController::class, 'countries'])->name('countries.index');
            Route::get('/routes', [RouteController::class, 'index'])->name('routes.index');
            Route::post('/routes', [RouteController::class, 'store'])->name('routes.store');

            // Customers
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');

            // Global Pricing (price per lb)
            Route::get('/settings/pricing', [PricingSettingController::class, 'show'])->name('settings.pricing.show');
            Route::put('/settings/pricing', [PricingSettingController::class, 'update'])->name('settings.pricing.update');

            // Packages & Categories (seco, frio, congelado)
            Route::get('/package-categories', [PackageController::class, 'categories'])->name('packages.categories');
            Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
            Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');

            // Trips (international SV->US & local delivery)
            Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
            Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
            Route::patch('/trips/{trip}/status', [TripController::class, 'updateStatus'])->name('trips.update-status');

            // Fleet / Trucks (repartidor isolated to assigned truck)
            Route::get('/trucks', [TruckController::class, 'index'])->name('trucks.index');
            Route::get('/trucks/{truck}', [TruckController::class, 'show'])->name('trucks.show');
            Route::post('/trucks', [TruckController::class, 'store'])->name('trucks.store');
            Route::post('/trucks/{truck}/packages', [TruckController::class, 'loadPackages'])->name('trucks.load-packages');
            Route::post('/trucks/{truck}/start-route', [TruckController::class, 'startRoute'])->name('trucks.start-route');
        });

        // Admin RBAC management (assign extra permissions to any user)
        Route::prefix('admin')
            ->middleware('permission:users.manage_permissions')
            ->group(function (): void {
                Route::get('/users/{user}/permissions', [UserPermissionController::class, 'show'])
                    ->name('admin.users.permissions.show');
                Route::put('/users/{user}/permissions', [UserPermissionController::class, 'sync'])
                    ->name('admin.users.permissions.sync');
            });
    });
});
