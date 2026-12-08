<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\OtpPasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ForgotPasswordOtpController extends Controller
{
    public function __construct(
        private readonly OtpPasswordResetService $otpService
    ) {}

    public function showRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendOtp(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = $request->validated()['email'];

        $this->otpService->requestOtp($email, $request->ip());

        $request->session()->put('password_reset_email', $email);
        $request->session()->forget('password_reset_verified');

        return redirect()
            ->route('password.otp.form')
            ->with('success', OtpPasswordResetService::NEUTRAL_MESSAGE);
    }

    public function showVerifyForm(Request $request): View
    {
        return view('auth.verify-otp', [
            'email' => old('email', $request->session()->get('password_reset_email', '')),
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $result = $this->otpService->verifyOtp($validated['email'], $validated['otp']);

        if (! $result['ok']) {
            return back()
                ->withInput(['email' => $validated['email']])
                ->withErrors(['otp' => $result['message']]);
        }

        $request->session()->put('password_reset_email', $validated['email']);
        $request->session()->put('password_reset_verified', [
            'id_pengguna' => (int) $result['pengguna']->id_pengguna,
            'id_otp' => (int) $result['otp']->id_otp,
            'verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('password.reset.form')
            ->with('success', 'Kode OTP terverifikasi. Silakan buat password baru Anda.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $verified = $request->session()->get('password_reset_verified');

        if (! is_array($verified) || empty($verified['id_pengguna']) || empty($verified['id_otp'])) {
            return redirect()
                ->route('password.request')
                ->with('warning', 'Silakan verifikasi kode OTP terlebih dahulu sebelum mengatur password baru.');
        }

        return view('auth.reset-password', [
            'email' => $request->session()->get('password_reset_email', ''),
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        $verified = $request->session()->get('password_reset_verified');

        if (! is_array($verified) || empty($verified['id_pengguna']) || empty($verified['id_otp'])) {
            return redirect()
                ->route('password.request')
                ->with('warning', 'Sesi verifikasi OTP tidak ditemukan atau sudah berakhir. Silakan ulangi permintaan OTP.');
        }

        $updated = $this->otpService->resetPassword(
            penggunaId: (int) $verified['id_pengguna'],
            otpId: (int) $verified['id_otp'],
            newPassword: $request->validated()['password'],
            ip: $request->ip()
        );

        if (! $updated) {
            $request->session()->forget(['password_reset_verified']);

            return redirect()
                ->route('password.request')
                ->with('warning', 'Kode OTP sudah kedaluwarsa atau sudah digunakan. Silakan minta kode OTP baru.');
        }

        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diperbarui. Seluruh sesi lain telah dikeluarkan. Silakan masuk dengan password baru Anda.');
    }
}
