<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin() 
                ? redirect()->route('admin.dashboard') 
                : redirect('/');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string|email|max:255',
            'password' => 'required|string|max:4096',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');
        $key = 'login:' . hash('sha256', mb_strtolower($credentials['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '
                . RateLimiter::availableIn($key) . ' detik.'])->onlyInput('email');
        }

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            $user = Auth::user();
            $request->session()->put('auth_password_hash.' . $user->id, $user->getAuthPassword());

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', "Halo {$user->name}! Anda berhasil masuk sebagai Administrator.");
            }

            return redirect()->intended('/')
                ->with('success', "Halo {$user->name}! Senang melihatmu kembali di TaniMart 🌱");
        }

        RateLimiter::hit($key, 60);

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak cocok dengan data kami.',
        ])->onlyInput('email');
    }

    /**
     * Tampilkan formulir registrasi
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return Auth::user()->isAdmin() 
                ? redirect()->route('admin.dashboard') 
                : redirect('/');
        }

        return view('auth.register');
    }

    /**
     * Proses pendaftaran akun baru
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'buyer_address' => 'required|string|max:500',
            'refund_bank' => 'required|string|max:80',
            'refund_account_holder' => 'required|string|max:100',
            'refund_account_number' => ['required', 'string', 'regex:/^[0-9]{5,32}$/'],
            'password' => 'required|string|min:6|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Gunakan email lain atau silakan login.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal harus 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        // Pendaftaran publik selalu berstatus user/pelanggan (bisa belanja & jual produk).
        $role = 'user';

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'password' => Hash::make($validated['password']),
        ]);

        $user->forceFill(collect($validated)->only([
            'buyer_address', 'refund_bank', 'refund_account_holder', 'refund_account_number',
        ])->all())->save();

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth_password_hash.' . $user->id, $user->getAuthPassword());

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('success', "Pendaftaran berhasil! Selamat datang di Dashboard Admin, {$user->name}.");
        }

        return redirect('/')
            ->with('success', "Pendaftaran berhasil! Selamat bergabung di TaniMart, {$user->name} 🌱");
    }

    /**
     * Proses keluar (logout)
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar dari akun.');
    }
}

