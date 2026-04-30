<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

//Public API:(API v1)
Route::prefix('v1')->group(function () {
//    Homepage aggregate
    Route::get('homepage', [\App\Http\Controllers\Api\V1\HomepageController::class, 'index']);
// Partner-based authentication endpoints
    Route::get('auth/check', [\App\Http\Controllers\Api\V1\AuthController::class, 'check']);
    Route::get('auth/callback', [\App\Http\Controllers\Api\V1\AuthController::class, 'callback']);
});


