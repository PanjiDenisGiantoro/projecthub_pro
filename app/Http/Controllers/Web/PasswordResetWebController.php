<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetWebController extends Controller
{
    public function showRequest()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => 'required|email'], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $status = PasswordBroker::sendResetLink(
            ['email' => $request->email],
            fn (User $user, string $token) => $user->notify(new ResetPasswordLink($token))
        );

        if ($status === PasswordBroker::RESET_THROTTLED) {
            return back()->withErrors(['email' => 'Link reset baru saja dikirim. Tunggu sebentar sebelum meminta lagi.'])
                ->onlyInput('email');
        }

        // Pesan sama untuk email terdaftar / tidak, supaya tidak bisa dipakai
        // untuk mengecek email mana yang punya akun.
        return back()->with('status', 'Jika email terdaftar, link reset password sudah dikirim. Periksa inbox atau folder spam.')
            ->onlyInput('email');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ], [
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $status = PasswordBroker::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'       => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Keluarkan juga sesi aplikasi mobile.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link reset tidak valid atau sudah kedaluwarsa. Silakan minta link baru.'])
                ->onlyInput('email');
        }

        return redirect()->route('login')->with('status', 'Password berhasil direset. Silakan login dengan password baru.');
    }
}
