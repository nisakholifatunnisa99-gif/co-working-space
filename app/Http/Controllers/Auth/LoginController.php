<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Pengguna;
use App\Services\AuditLogService;
use App\Services\GuestOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LoginController extends Controller
{
    public function __construct(
        private readonly GuestOrderService $guestOrderService,
        private readonly AuditLogService $auditLog,
    ) {}

    public function show(Request $request): View
    {
        if ($request->boolean('clear_draft')) {
            $this->guestOrderService->clearDraft($request);
        }

        return view('auth.login', [
            'pendingGuestOrder' => $this->guestOrderService->bannerSummary($request),
        ]);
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

        $this->auditLog->record(
            aksi: 'login',
            modul: 'auth',
            pelaku: $pengguna,
            tabelTarget: 'pengguna',
            idTarget: (int) $pengguna->id_pengguna,
            alamatIp: $request->ip()
        );

        if ($this->guestOrderService->hasPendingOrder($request)) {
            if ($pengguna->peran !== Pengguna::PERAN_PELANGGAN || ! $request->boolean('continue_guest_order', true)) {
                $this->guestOrderService->clearDraft($request);

                return redirect()->route($pengguna->dashboardRouteName());
            }

            $draft = $this->guestOrderService->getDraft($request);

            try {
                $transaksi = $this->guestOrderService->convertDraftToTransaction($request, $pengguna);

                if ($transaksi !== null) {
                    return redirect()
                        ->route('customer.bookings.pay', $transaksi)
                        ->with('success', "Berhasil masuk! Pesanan Anda ({$transaksi->kode_transaksi}) siap dilanjutkan ke pembayaran.");
                }
            } catch (ConflictHttpException|ValidationException $e) {
                $errorMsg = $e instanceof ValidationException
                    ? (collect($e->errors())->flatten()->first() ?: 'Pesanan Anda tidak dapat diproses saat ini.')
                    : $e->getMessage();

                $this->guestOrderService->clearDraft($request);

                if (($draft['type'] ?? null) === 'space' && filled($draft['room_slug'] ?? null)) {
                    return redirect()
                        ->route('customer.spaces.detail', $draft['room_slug'])
                        ->with('warning', $errorMsg);
                }

                if (($draft['type'] ?? null) === 'menu') {
                    return redirect()
                        ->route('customer.menu')
                        ->with('warning', $errorMsg);
                }

                return redirect()
                    ->route($pengguna->dashboardRouteName())
                    ->with('warning', $errorMsg);
            } catch (\Throwable $e) {
                Log::warning('Gagal mengonversi draf pesanan tamu saat login.', [
                    'pengguna_id' => $pengguna->id_pengguna,
                    'error' => $e->getMessage(),
                ]);
                $this->guestOrderService->clearDraft($request);

                return redirect()
                    ->route($pengguna->dashboardRouteName())
                    ->with('warning', 'Pesanan sementara Anda tidak dapat dilanjutkan otomatis. Silakan buat ulang pesanan Anda.');
            }
        }

        return redirect()->route($pengguna->dashboardRouteName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $pengguna = Auth::user();

        if ($pengguna instanceof Pengguna) {
            $this->auditLog->record(
                aksi: 'logout',
                modul: 'auth',
                pelaku: $pengguna,
                tabelTarget: 'pengguna',
                idTarget: (int) $pengguna->id_pengguna,
                alamatIp: $request->ip()
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari akun.');
    }
}
