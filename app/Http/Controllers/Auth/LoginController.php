<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class LoginController extends Controller
{
    /**
     * Tampilkan form login
     * GET /login
     */
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login
     * POST /login
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($data)) {
            $request->session()->regenerate();
            return redirect()->intended(route('permintaan.index'));
        }

        return back()->withErrors(['email' => 'Email atau kata sandi salah.'])
                     ->onlyInput('email');
    }

    /**
     * Proses logout
     * POST /logout
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
