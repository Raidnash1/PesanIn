<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param  \App\Http\Requests\Auth\LoginRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        $kredensial = ['email' => $request->email, 'password' => $request->password];

        if (Auth::guard('web')->attempt($kredensial)) {
            $user = Auth::guard('web')->user();

            if ($user->aktif === false) {
                Auth::guard('web')->logout();

                return back()->withErrors(['email' => 'Akun Anda sudah dinonaktifkan pemilik kedai.'])->onlyInput('email');
            }

            $request->session()->regenerate();

            return match ((string) $user->role) {
                'superadmin' => redirect()->route('superadmin.langganan.index'),
                'kasir' => redirect()->route('kasir.index'),
                'dapur' => redirect()->route('dapur.index'),
                default => redirect()->intended(RouteServiceProvider::HOME),
            };
        }

        if (Auth::guard('pelanggan')->attempt($kredensial)) {
            $request->session()->regenerate();

            return redirect()->route('menus.index');
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }


    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
