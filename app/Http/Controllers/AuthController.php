<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $next = (string) $request->query('next', '');
        if (str_starts_with($next, '/') && ! str_starts_with($next, '//')) {
            session(['url.intended' => url($next)]); // return to the same activity after sign in
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email or password is incorrect.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request)
    {
        $domain = env('UNIVERSITY_DOMAIN', 'strathmore.edu');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'unique:users,email', fn ($a, $v, $fail) => str_ends_with(strtolower($v), '@'.$domain) ?: $fail("Use your @{$domain} email.")],
            'password' => 'required|min:8|confirmed',
        ]);
        $user = User::create($data);
        UserRole::create(['user_id' => $user->id, 'role' => 'volunteer']);
        Auth::login($user);
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
