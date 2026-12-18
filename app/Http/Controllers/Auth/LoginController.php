<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pengguna = Pengguna::query()
            ->whereRaw('LOWER(email) = ?', [$validated['email']])
            ->first();

        if ($pengguna === null || ! Hash::check($validated['password'], $pengguna->kata_sandi)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password tidak sesuai.']);
        }

        if ($pengguna->isWalkinSystemAccount()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password tidak sesuai.']);
        }

        if ($pengguna->status_persetujuan !== Pengguna::PERSETUJUAN_DISETUJUI) {
            $message = $pengguna->status_persetujuan === Pengguna::PERSETUJUAN_DITOLAK
                ? 'Pengajuan akun Anda ditolak oleh Owner. Silakan hubungi administrator.'
                : 'Akun Anda masih menunggu persetujuan Owner dan belum dapat digunakan untuk masuk.';

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        if (! $pengguna->status_aktif) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.']);
        }

        Auth::login($pengguna, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('kasir_login_at', now('Asia/Jakarta')->toIso8601String());

        return redirect()->route($pengguna->dashboardRouteName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari akun.');
    }
}
