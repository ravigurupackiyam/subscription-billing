<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Middleware\AuthenticateMerchant;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::middleware(AuthenticateMerchant::class)->group(function () {
    Route::get('/merchants/{id}/dashboard', [DashboardController::class, 'show']);
});
