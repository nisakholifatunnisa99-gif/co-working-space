<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Services\GuestOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class RegisterController extends Controller
{
    public function __construct(
        private readonly GuestOrderService $guestOrderService,
    ) {}

    public function show(Request $request): View
    {
        if ($request->boolean('clear_draft')) {
            $this->guestOrderService->clearDraft($request);
        }

        return view('auth.register', [
            'pendingGuestOrder' => $this->guestOrderService->bannerSummary($request),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pengguna = DB::transaction(function () use ($validated): Pengguna {
            $pengguna = Pengguna::query()->create([
                'nama' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['phone'],
                'kata_sandi' => Hash::make($validated['password']),
                'peran' => Pengguna::PERAN_PELANGGAN,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
            ]);

            Poin::query()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'total_poin' => 0,
                'poin_hutang' => 0,
            ]);

            return $pengguna;
        });

        Auth::login($pengguna);
        $request->session()->regenerate();

        if ($this->guestOrderService->hasPendingOrder($request)) {
            if (! $request->boolean('continue_guest_order', true)) {
                $this->guestOrderService->clearDraft($request);

                return redirect()->route($pengguna->dashboardRouteName());
            }

            $draft = $this->guestOrderService->getDraft($request);

            try {
                $transaksi = $this->guestOrderService->convertDraftToTransaction($request, $pengguna);

                if ($transaksi !== null) {
                    return redirect()
                        ->route('customer.bookings.pay', $transaksi)
                        ->with('success', "Akun berhasil dibuat! Pesanan Anda ({$transaksi->kode_transaksi}) siap dilanjutkan ke pembayaran.");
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
                Log::warning('Gagal mengonversi draf pesanan tamu saat registrasi.', [
                    'pengguna_id' => $pengguna->id_pengguna,
                    'error' => $e->getMessage(),
                ]);
                $this->guestOrderService->clearDraft($request);

                return redirect()
                    ->route($pengguna->dashboardRouteName())
                    ->with('warning', 'Akun berhasil dibuat, namun pesanan sementara Anda perlu dibuat ulang.');
            }
        }

        return redirect()
            ->route($pengguna->dashboardRouteName())
            ->with('success', 'Akun berhasil dibuat! Selamat datang di Pangrango Space.');
    }
}
