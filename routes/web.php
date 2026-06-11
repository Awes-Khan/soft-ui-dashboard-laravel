<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoUserController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\InterviewController;
use App\Http\Controllers\Admin\PlaybookController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ResetController;
use App\Http\Controllers\SessionsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


// All application routes that require authentication are now admin-only
Route::get('/', [HomeController::class, 'home']);
Route::prefix('admins')->middleware('auth:admin')->group(function () {

	Route::get('/', [HomeController::class, 'home']);

	Route::get('dashboard', function () {
		return view('dashboard');
	})->name('dashboard');

    // In-session password change for admins (modal-based UI; only POST endpoint needed)
    Route::post('change-password', [ChangePasswordController::class, 'updateInSession'])->name('password.change.update');

//	Route::get('billing', function () {
//		return view('billing');
//	})->name('billing');
//
//	Route::get('profile', function () {
//		return view('profile');
//	})->name('profile');
//
//	Route::get('rtl', function () {
//		return view('rtl');
//	})->name('rtl');
//
//	Route::get('user-management', function () {
//		return view('laravel-examples/user-management');
//	})->name('user-management');
//
//	Route::get('tables', function () {
//		return view('tables');
//	})->name('tables');
//
//	Route::get('virtual-reality', function () {
//		return view('virtual-reality');
//	})->name('virtual-reality');
//
//	Route::get('static-sign-in', function () {
//		return view('static-sign-in');
//	})->name('sign-in');
//
//	Route::get('static-sign-up', function () {
//		return view('static-sign-up');
//	})->name('sign-up');

//    // User profile management (admin-only)
//    Route::get('/user-profile', [InfoUserController::class, 'create']);
//    Route::post('/user-profile', [InfoUserController::class, 'store']);


    // Playbook admin management
    Route::prefix('playbooks')->group(function () {
        Route::get('edit', [PlaybookController::class, 'edit']);
        Route::put('/', [PlaybookController::class, 'update']);
    });

	// Policies management under /admins/policies/{name}
	Route::prefix('policies')->group(function () {
		// maps to /admins/policies/{name}/edit
		Route::get('{name}/edit', [PageController::class, 'edit']);
		// maps to PUT /admins/policies/{name}
		Route::put('{name}', [PageController::class, 'update']);
	});

    // Section management under /admins/sections/{name}
    Route::prefix('sections')->group(function () {
		// maps to /admins/sections/{name}/edit
		Route::get('{name}/edit', [PageController::class, 'edit']);
		// maps to PUT /admins/sections/{name}
		Route::put('{name}', [PageController::class, 'update']);

	});

    // Interviews admin management
    // Simple pages for create/edit placed before parameter routes to avoid route conflicts
    Route::get('interviews/create', [InterviewController::class, 'create']);
    Route::get('interviews/{id}/edit', [InterviewController::class, 'edit']);
    Route::post('interviews', [InterviewController::class, 'store']);
    Route::put('interviews/{id}', [InterviewController::class, 'update']);
    Route::get('interviews', [InterviewController::class, 'index']);
    Route::post('interviews/{id}/toggle-active', [InterviewController::class, 'toggleActive']);
    Route::post('interviews/{id}/toggle-feature', [InterviewController::class, 'toggleFeature']);
    Route::delete('interviews/{id}', [InterviewController::class, 'destroy']);

    // Sub-admins management (super admin only)
    Route::middleware('super-admin')->prefix('admins')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::get('/create-modal', [AdminUserController::class, 'create']);
        Route::get('/{id}/edit-modal', [AdminUserController::class, 'edit']);
        Route::post('/', [AdminUserController::class, 'store']);
        Route::put('/{id}', [AdminUserController::class, 'update']);
        Route::delete('/{id}', [AdminUserController::class, 'destroy']);
    });

	// Logout (support POST and GET for compatibility)
	Route::post('/logout', [SessionsController::class, 'destroy']);
	Route::get('/logout', [SessionsController::class, 'destroy']);

});



// Guest routes now point to admins auth endpoints
Route::group(['middleware' => 'guest'], function () {
	// Legacy/alternate session routes for compatibility
	Route::get('/session', function () { return redirect('/admins/login'); });
	Route::post('/session', [SessionsController::class, 'store']);
	Route::get('/sessions', function () { return redirect('/admins/login'); });
	Route::post('/sessions', [SessionsController::class, 'store']);
//	Route::get('/admins/register', [RegisterController::class, 'create']); // Disabled registration UI but can be created via API.
	Route::post('/admins/new', [RegisterController::class, 'store']);

	// Admin login
	Route::get('/admins/login', [SessionsController::class, 'create']);
	Route::post('/admins/login', [SessionsController::class, 'store']);

	Route::get('/admins/login/forgot-password', [ResetController::class, 'create']);
	Route::post('/admins/forgot-password', [ResetController::class, 'sendEmail']);
	Route::get('/admins/reset-password/{token}', [ResetController::class, 'resetPass'])->name('password.reset');
	Route::post('/admins/reset-password', [ChangePasswordController::class, 'changePassword'])->name('password.update');

});

// Fallback route for admin login page
Route::get('/admins/login', function () {
	return view('session/login-session');
})->name('login');
Route::get('/health', function () {
    return response()->json(['status' => 'ok'], 200);
});
