<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('auth.login');
})->middleware('guest');

Auth::routes(['register' => false]);

Route::group(['middleware' => 'auth'], function () {
    // Dashboard: daily sales summary + low-stock alerts (login still lands on the POS screen)
    Route::get('/home', [\App\Http\Controllers\DashboardController::class, 'index'])->name('home');

    // Partner integrations (see INTEGRATION.md)
    Route::middleware('can:access_settings')->group(function () {
        Route::get('/integrations', [\App\Http\Controllers\IntegrationsController::class, 'index'])
            ->name('integrations.index');
        Route::post('/integrations/{system}/test', [\App\Http\Controllers\IntegrationsController::class, 'test'])
            ->whereIn('system', ['payment', 'crm', 'inventory', 'marketing'])
            ->name('integrations.test');
        Route::post('/integrations/{system}/sync', [\App\Http\Controllers\IntegrationsController::class, 'sync'])
            ->whereIn('system', ['payment', 'crm', 'inventory', 'marketing'])
            ->name('integrations.sync');
    });

    Route::get('/warehouse/low-stock', [\App\Http\Controllers\IntegrationsController::class, 'lowStock'])
        ->middleware('can:access_products')
        ->name('warehouse.low-stock');
});

