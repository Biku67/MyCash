<?php

use App\Http\Controllers\Api\MobileController;
use Illuminate\Support\Facades\Route;

// ─── MOBILE APP ENDPOINTS (React Native / Mobile Client) ───────────────────────
Route::post('/mobile/login', [MobileController::class, 'login'])->middleware('throttle:10,1');
Route::get('/mobile/dashboard', [MobileController::class, 'dashboard']);
Route::get('/mobile/history', [MobileController::class, 'history']);
