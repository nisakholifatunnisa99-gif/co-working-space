<?php

namespace App\Http\Controllers;

use App\Services\TableQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class TableQrController extends Controller
{
    public function __construct(
        private readonly TableQrService $tableQr,
    ) {}

    /**
     * Endpoint tujuan saat QR Code meja dipindai langsung (GET /meja/{tableCode}/pesan).
     */
    public function enter(Request $request, string $tableCode): RedirectResponse|JsonResponse
    {
        $table = $this->tableQr->resolveTable($tableCode);

        if ($table === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Kode meja atau QR tidak valid atau tidak terdaftar.',
                ], 404);
            }

            abort(404, 'Kode meja atau QR tidak valid atau tidak terdaftar.');
        }

        $locked = $this->tableQr->lockInSession($request, $table);
        $message = $this->formatLockMessage($locked);
        $redirectUrl = $this->tableQr->redirectUrlForActor($request);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'table' => $locked,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect()->to($redirectUrl)->with('success', $message);
    }

    /**
     * Halaman scanner QR/Barcode meja in-browser + simulasi input kode meja.
     */
    public function scanner(Request $request): View
    {
        $cafeTables = $this->tableQr->cafeCatalog();
        $coworkSeats = $this->tableQr->coworkSeatCatalog();

        return view('public.table-qr-scan', [
            'lockedTable' => $this->tableQr->getLockedTable($request),
            'cafeTables' => $cafeTables,
            'coworkSeats' => $coworkSeats,
            'orderUrl' => $this->tableQr->redirectUrlForActor($request),
        ]);
    }

    /**
     * Endpoint POST untuk memproses hasil scan dari kamera/barcode scanner in-app.
     */
    public function resolveScan(Request $request): JsonResponse
    {
        $rawInput = $request->input('code')
            ?? $request->input('qr_data')
            ?? $request->input('table_code')
            ?? $request->input('scanned_text');

        if (! is_string($rawInput) || trim($rawInput) === '' || strlen($rawInput) > 500) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode QR atau nomor meja wajib diisi.',
                'errors' => [
                    'code' => ['Kode QR atau nomor meja wajib diisi.'],
                ],
            ], 422);
        }

        $table = $this->tableQr->resolveTable($rawInput);

        if ($table === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode QR / Barcode meja tidak valid atau tidak terdaftar di Pangrango Space.',
                'errors' => [
                    'code' => ['Kode meja tidak ditemukan dalam katalog aktif Pangrango Space.'],
                ],
            ], 422);
        }

        $locked = $this->tableQr->lockInSession($request, $table);
        $message = $this->formatLockMessage($locked);
        $redirectUrl = $this->tableQr->redirectUrlForActor($request);

        $request->session()->flash('success', $message);

        return response()->json([
            'ok' => true,
            'message' => $message,
            'table' => $locked,
            'redirect_url' => $redirectUrl,
        ]);
    }

    /**
     * Halaman Admin untuk menampilkan & mencetak seluruh QR Code Meja & Kursi.
     */
    public function adminIndex(Request $request): View
    {
        $cafeTables = $this->tableQr->cafeCatalog();
        $coworkSeats = $this->tableQr->coworkSeatCatalog();
        $scannerUrl = Route::has('table.qr.scanner')
            ? route('table.qr.scanner')
            : url('/scan-meja');

        return view('admin.table-qr', [
            'cafeTables' => $cafeTables,
            'coworkSeats' => $coworkSeats,
            'totalTables' => count($cafeTables) + count($coworkSeats),
            'scannerUrl' => $scannerUrl,
        ]);
    }

    /**
     * @param  array<string, mixed>  $locked
     */
    private function formatLockMessage(array $locked): string
    {
        $label = (string) ($locked['label'] ?? $locked['code'] ?? 'Meja');
        $area = (string) ($locked['area'] ?? '');

        if ($area !== '' && ($locked['service_type'] ?? 'cafe') === 'cowork') {
            return "{$label} ({$area}) berhasil dipindai dan dikunci untuk pesanan Anda.";
        }

        return "{$label} berhasil dipindai dan dikunci untuk pesanan Anda.";
    }
}
