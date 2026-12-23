<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    /**
     * Menampilkan halaman lupa password.
     */
    public function create(): View
    {
        return view('pages.auth.lupa_password');
    }

    /**
     * Mengirimkan tautan reset password ke email secara aman.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $isEnglish = app()->getLocale() === 'en';

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
            ],
        ], [
            'email.required' => $isEnglish
                ? 'Email address is required.'
                : 'Alamat email wajib diisi.',

            'email.email' => $isEnglish
                ? 'Please enter a valid email address.'
                : 'Masukkan alamat email yang valid.',

            'email.max' => $isEnglish
                ? 'Email address is too long.'
                : 'Alamat email terlalu panjang.',
        ]);

        $normalizedEmail = Str::lower(trim($validated['email']));

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => $isEnglish
                        ? 'Email is not registered. Please register first.'
                        : 'Email Belum Terdaftar. Silakan Registrasi terlebih dahulu.',
                ]);
        }

        if ($user->is_blacklisted) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => $isEnglish
                        ? 'This account is suspended. Please contact our Customer Service.'
                        : 'Akun ini sedang dinonaktifkan. Silakan hubungi layanan pelanggan kami.',
                ]);
        }

        try {
            $status = Password::sendResetLink([
                'email' => $user->email,
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email reset password.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => $isEnglish
                        ? 'Failed to send the reset email right now. Please try again in a moment.'
                        : 'Gagal mengirim email reset password saat ini. Silakan coba beberapa saat lagi.',
                ]);
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with(
                'status',
                $isEnglish
                    ? 'Password reset link has been sent to your email. Please check your inbox or spam folder.'
                    : 'Tautan reset password berhasil dikirim ke email Anda. Silakan periksa kotak masuk atau folder spam.'
            );
        }

        if ($status === Password::RESET_THROTTLED) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => $isEnglish
                        ? 'Please wait before requesting another password reset link.'
                        : 'Silakan tunggu beberapa saat sebelum meminta tautan reset password kembali.',
                ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => $isEnglish
                    ? 'Unable to send the password reset link. Please try again.'
                    : 'Gagal mengirim tautan reset password. Silakan coba kembali.',
            ]);
    }

    /**
     * Menampilkan halaman pengaturan password baru.
     */
    public function edit(Request $request, string $token): View
    {
        $rawEmail = (string) $request->query('email', '');
        $normalizedEmail = Str::lower(trim($rawEmail));

        $isTokenValid = true;
        if ($normalizedEmail !== '') {
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->first();

            $isTokenValid = $user !== null
                && ! $user->is_blacklisted
                && Password::tokenExists($user, $token);
        }

        return view('pages.auth.reset_password', [
            'token' => $token,
            'email' => $rawEmail,
            'isTokenValid' => $isTokenValid,
        ]);
    }

    /**
     * Memproses perubahan password.
     */
    public function update(Request $request): RedirectResponse
    {
        $isEnglish = app()->getLocale() === 'en';

        $validated = $request->validate([
            'token' => [
                'required',
                'string',
            ],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
            ],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)->letters()->numbers(),
            ],
        ], [
            'email.required' => $isEnglish
                ? 'Email address is required.'
                : 'Alamat email wajib diisi.',

            'email.email' => $isEnglish
                ? 'Please enter a valid email address.'
                : 'Masukkan alamat email yang valid.',

            'password.required' => $isEnglish
                ? 'New password is required.'
                : 'Kata sandi baru wajib diisi.',

            'password.confirmed' => $isEnglish
                ? 'Password confirmation does not match.'
                : 'Konfirmasi kata sandi tidak cocok.',

            'password.min' => $isEnglish
                ? 'Password must contain at least 8 characters.'
                : 'Kata sandi minimal 8 karakter.',

            'password.letters' => $isEnglish
                ? 'Password must contain letters.'
                : 'Kata sandi harus mengandung huruf.',

            'password.numbers' => $isEnglish
                ? 'Password must contain numbers.'
                : 'Kata sandi harus mengandung angka.',
        ]);

        $normalizedEmail = Str::lower(trim($validated['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if (! $user || $user->is_blacklisted) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => $isEnglish
                        ? 'The password reset link is invalid or has expired.'
                        : 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
                ]);
        }

        $status = Password::reset(
            [
                'email' => $user->email,
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $resetUser, string $password): void {
                $resetUser->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($resetUser));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->to(localized_route('login'))
                ->with(
                    'success',
                    $isEnglish
                        ? 'Your password has been changed successfully. Please sign in.'
                        : 'Kata sandi berhasil diperbarui. Silakan masuk kembali.'
                );
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => $isEnglish
                    ? 'The password reset link is invalid or has expired.'
                    : 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
            ]);
    }
}
