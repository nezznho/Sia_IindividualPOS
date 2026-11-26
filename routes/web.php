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
    // POS-only mode: the dashboard is replaced by the POS screen.
    Route::get('/home', function () {
        return redirect()->route('app.pos.index');
    })->name('home');

    Route::get('/sales-purchases/chart-data', 'HomeController@salesPurchasesChart')
        ->name('sales-purchases.chart');

    Route::get('/current-month/chart-data', 'HomeController@currentMonthChart')
        ->name('current-month.chart');

    Route::get('/payment-flow/chart-data', 'HomeController@paymentChart')
        ->name('payment-flow.chart');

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

