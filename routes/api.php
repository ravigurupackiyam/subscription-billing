<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\MerchantController;
use App\Http\Controllers\PlanController;
use App\Http\Middleware\AuthenticateMerchant;
use App\Http\Middleware\AuthenticateAdmin;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('/merchants', [MerchantController::class, 'createMerchants'])
    ->middleware([AuthenticateAdmin::class, 'throttle:10,1']);

Route::middleware(AuthenticateMerchant::class)->group(function () {
    Route::get('/merchants/{id}/dashboard', [DashboardController::class, 'show']);
    Route::post('/usage', [UsageController::class, 'store'])->middleware('throttle:usage');
    Route::post('/subscriptions', [SubscriptionController::class, 'store']);
    Route::post('/subscriptions/{id}/change-plan', [SubscriptionController::class, 'changePlan']);
    Route::post('/plans', [PlanController::class, 'store']);
    Route::patch('/plans/{id}', [PlanController::class, 'update']);
    Route::post('/customers', [MerchantController::class, 'createCustomers']);
});
