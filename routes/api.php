<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;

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
    Route::get('playbook', [\App\Http\Controllers\Api\V1\PlaybookController::class, 'mockAPIData']);
// Partner-based authentication endpoints - these need to set session cookies, serve them under the web middleware
    Route::middleware('web')->group(function () {
        Route::get('auth/check', [AuthController::class, 'check']);
        Route::get('auth/callback', [AuthController::class, 'callback']);
    });
    // Token-based check: client posts a token and receives user details if valid
    Route::post('auth/check', [\App\Http\Controllers\Api\V1\AuthController::class, 'checkToken']);
});

Route::get('pages/playbook', [\App\Http\Controllers\Api\V1\PlaybookController::class, 'index']);
