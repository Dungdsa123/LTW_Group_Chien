<?php

use Illuminate\Support\Facades\Route;
use App\Training\Routes as ExampleRoutes;

// Đây là điểm vào thực hành, không tuyên bố module nghiệp vụ đã hoàn thành.
// Scanner lõi đã bọc web + module.active:Subscriptions; vẫn phải thêm auth/can ở đây.
Route::redirect('/modules/subscriptions', '/modules/subscriptions/examples')
    ->middleware(['auth', 'can:access Subscriptions'])->name('modules.subscriptions.index');
ExampleRoutes::register('Subscriptions', 'subscriptions');

\Illuminate\Support\Facades\Route::prefix('modules/subscriptions/api/plans/{plan}/versions')
    ->middleware(['auth', 'can:access Subscriptions'])
    ->controller(\Modules\Subscriptions\Http\Controllers\PlanVersionController::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/', 'index')->middleware('can:subscriptions.plans.view');
        \Illuminate\Support\Facades\Route::post('/', 'store')->middleware('can:subscriptions.plans.manage');
        \Illuminate\Support\Facades\Route::patch('/{version}', 'update')->middleware('can:subscriptions.plans.manage');
    });

\Illuminate\Support\Facades\Route::prefix('modules/subscriptions/api/plans/{plan}/versions')
    ->middleware(['auth', 'can:access Subscriptions', 'can:subscriptions.plans.view'])
    ->controller(\Modules\Subscriptions\Http\Controllers\PlanVersionController::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/effective', 'effective');
        \Illuminate\Support\Facades\Route::get('/{version}', 'show');
    });
