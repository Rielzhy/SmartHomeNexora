<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Pendaftaran terbuka untuk akun pertama, atau terus jika REGISTRATION_OPEN=true. */
    public static function bisaDaftar(): bool
    {
        return (bool) config('dashboard.registration_open') || ! User::query()->exists();
    }

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('login', ['bisaDaftar' => self::bisaDaftar()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Tetap memeriksa hash walau email tidak ada, supaya waktu respons sama.
        $hash = $user?->password ?? '$2y$12$U5SCIhzejThMcbwA/uWNm.zrLPw/LodBTS25d0DXDFXGdGl1aBk/G';
        $cocok = Hash::check($data['password'], $hash);

        if (! $user || ! $cocok) {
            return back()->withInput($request->only('email'))
                ->withErrors(['password' => 'Email atau kata sandi salah.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function formDaftar(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if (! self::bisaDaftar()) {
            return redirect()->route('login');
        }

        return view('daftar');
    }

    public function daftar(Request $request): RedirectResponse
    {
        if (! self::bisaDaftar()) {
            return redirect()->route('login')->withErrors(['password' => 'Pendaftaran ditutup.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed'],
        ]);

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
