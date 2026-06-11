<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ChangePasswordController extends Controller
{
    /**
     * Handle reset via emailed token (forgot-password flow for admins login page)
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect('/admins/login')->with('success', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }


    /**
     * Update the password for the currently authenticated admin.
     */
    public function updateInSession(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = Auth::guard('admin')->user();
        if (!$user) {
            return redirect('/admins/login');
        }

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.'])->withInput();
        }

        $user->password = Hash::make($request->input('password'));
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Optionally, you can log out other devices of this admin (if sessions enabled)
        if (method_exists(Auth::guard('admin'), 'logoutOtherDevices')) {
            try { Auth::guard('admin')->logoutOtherDevices($request->input('password')); } catch (\Throwable $e) { /* ignore if unsupported */ }
        }

        return back()->with('success', 'Password updated successfully.');
    }
}
