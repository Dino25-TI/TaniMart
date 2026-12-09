<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;

class PasswordRecoveryController extends Controller
{
    public function requestForm()
    {
        return view('auth.password-recovery', ['token' => null]);
    }

    public function send(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Password reset mail failed', ['error_type' => get_class($e)]);
            return back()->withErrors(['email' => 'Email pemulihan belum dapat dikirim. Hubungi admin.']);
        }
        return back()->with('success', 'Jika email terdaftar, petunjuk pemulihan akan dikirim.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.password-recovery', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => ['required'], 'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed']]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Kata sandi diperbarui. Silakan masuk.')
            : back()->withErrors(['email' => 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.']);
    }
}
