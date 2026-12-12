<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function request() { return view('auth.forgot'); }

    /** Same answer whether or not the email exists, so accounts cannot be probed. */
    public function email(Request $request)
    {
        $d = $request->validate(['email' => 'required|email']);
        try {
            Password::sendResetLink($d);
        } catch (\Throwable $e) {
            report($e);
        }
        return back()->with('ok', 'If that email has an account, a reset link has been sent.');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $d = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:8|confirmed']);
        $status = Password::reset($d, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Password updated. You can sign in now.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }
}
