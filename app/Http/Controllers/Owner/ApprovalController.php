<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\DetailPaketMenu;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\Pengguna;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\AuditLogService;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(): View
    {
        $tz = AvailabilityService::OPERATIONAL_TZ;

        $rows = PermintaanPersetujuan::query()
            ->with(['pengaju', 'pemeriksa'])
            ->where('jenis_aksi', '!=', 'refund')
            ->orderByRaw("CASE WHEN status_persetujuan = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_dibuat')
            ->orderByDesc('id_persetujuan')
            ->get();

        $context = $this->loadTargetContext($rows);

        $approvals = $rows
            ->map(fn (PermintaanPersetujuan $row): array => $this->formatApprovalItem($row, $tz, $context))
            ->values()
            ->all();

        $pendingApprovalsBadge = $rows->where('status_persetujuan', 'menunggu')->count();

        return view('owner.approvals', [
            'approvals' => $approvals,
            'pendingApprovalsBadge' => $pendingApprovalsBadge,
        ]);
    }

    public function approve(Request $request, PermintaanPersetujuan $permintaanPersetujuan): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ((string) $permintaanPersetujuan->jenis_aksi === 'refund') {
            return $this->errorResponse(
                $request,
                'Pengajuan refund diproses melalui halaman Dashboard Finance.',
                422
            );
        }

        if ((int) $permintaanPersetujuan->id_pengaju === (int) $actor->id_pengguna) {
            return $this->errorResponse(
                $request,
                'Anda tidak dapat menyetujui pengajuan yang diajukan oleh akun Anda sendiri.',
                403
            );
        }

        $rawNote = $request->input('catatan_keputusan');
        if (is_string($rawNote)) {
            $request->merge([
                'catatan_keputusan' => trim($rawNote) === '' ? null : trim($rawNote),
            ]);
        }

        $validated = $request->validate([
            'catatan_keputusan' => ['nullable', 'string', 'max:255'],
        ], [
            'catatan_keputusan.string' => 'Catatan persetujuan harus berupa teks.',
            'catatan_keputusan.max' => 'Catatan persetujuan maksimal 255 karakter.',
        ]);

        $note = $validated['catatan_keputusan'] ?? null;

        $result = DB::transaction(function () use ($permintaanPersetujuan, $actor, $note, $request): array {
            /** @var PermintaanPersetujuan $locked */
            $locked = PermintaanPersetujuan::query()
                ->where('id_persetujuan', $permintaanPersetujuan->id_persetujuan)
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $locked->jenis_aksi === 'refund') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan refund diproses melalui halaman Dashboard Finance.'];
            }

            if ((int) $locked->id_pengaju === (int) $actor->id_pengguna) {
                return ['ok' => false, 'status' => 403, 'message' => 'Anda tidak dapat menyetujui pengajuan yang diajukan oleh akun Anda sendiri.'];
            }

            if ((string) $locked->status_persetujuan !== 'menunggu') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan perubahan ini sudah diproses sebelumnya.'];
            }

            $oldValues = [
                'status_persetujuan' => $locked->status_persetujuan,
                'id_pemeriksa' => $locked->id_pemeriksa,
                'catatan_keputusan' => $locked->catatan_keputusan,
            ];

            $applyResult = $this->applyApprovedProposal($locked);
            if (! $applyResult['ok']) {
                return $applyResult;
            }

            $locked->update([
                'status_persetujuan' => 'disetujui',
                'id_pemeriksa' => $actor->id_pengguna,
                'catatan_keputusan' => $note,
                'waktu_diputuskan' => now(),
            ]);

            $this->auditLog->record(
                aksi: 'setujui_persetujuan_perubahan',
                modul: 'persetujuan',
                pelaku: $actor,
                tabelTarget: 'permintaan_persetujuan',
                idTarget: (int) $locked->id_persetujuan,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'jenis_aksi' => $locked->jenis_aksi,
                    'tabel_target' => $locked->tabel_target,
                    'id_target' => $locked->id_target,
                    'status_persetujuan' => $locked->status_persetujuan,
                    'id_pemeriksa' => $locked->id_pemeriksa,
                    'catatan_keputusan' => $locked->catatan_keputusan,
                    'target_applied' => $applyResult['applied'] ?? null,
                ],
                alamatIp: $request->ip()
            );

            return ['ok' => true, 'approval' => $locked];
        });

        if (! $result['ok']) {
            return $this->errorResponse($request, $result['message'], $result['status']);
        }

        /** @var PermintaanPersetujuan $updated */
        $updated = $result['approval']->load(['pengaju', 'pemeriksa']);
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $formatted = $this->formatApprovalItem($updated, $tz, $this->loadTargetContext(collect([$updated])));
        $pendingCount = $this->pendingCount();
        $message = "Pengajuan {$formatted['code']} berhasil disetujui dan diterapkan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'approval' => $formatted,
                'pending_count' => $pendingCount,
            ]);
        }

        return redirect()->route('owner.approvals')->with('success', $message);
    }

    public function reject(Request $request, PermintaanPersetujuan $permintaanPersetujuan): JsonResponse|RedirectResponse
    {
        $actor = $request->user();

        if ((string) $permintaanPersetujuan->jenis_aksi === 'refund') {
            return $this->errorResponse(
                $request,
                'Pengajuan refund diproses melalui halaman Dashboard Finance.',
                422
            );
        }

        if ((int) $permintaanPersetujuan->id_pengaju === (int) $actor->id_pengguna) {
            return $this->errorResponse(
                $request,
                'Anda tidak dapat menolak pengajuan yang diajukan oleh akun Anda sendiri.',
                403
            );
        }

        $rawReason = $request->input('alasan_penolakan', $request->input('catatan_keputusan'));
        if (is_string($rawReason)) {
            $request->merge([
                'alasan_penolakan' => trim($rawReason),
            ]);
        } elseif ($rawReason !== null && ! $request->has('alasan_penolakan')) {
            $request->merge([
                'alasan_penolakan' => $rawReason,
            ]);
        }

        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.string' => 'Alasan penolakan harus berupa teks.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 3 karakter.',
            'alasan_penolakan.max' => 'Alasan penolakan maksimal 255 karakter.',
        ]);

        $reason = $validated['alasan_penolakan'];

        $result = DB::transaction(function () use ($permintaanPersetujuan, $actor, $reason, $request): array {
            /** @var PermintaanPersetujuan $locked */
            $locked = PermintaanPersetujuan::query()
                ->where('id_persetujuan', $permintaanPersetujuan->id_persetujuan)
                ->lockForUpdate()
                ->firstOrFail();

            if ((string) $locked->jenis_aksi === 'refund') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan refund diproses melalui halaman Dashboard Finance.'];
            }

            if ((int) $locked->id_pengaju === (int) $actor->id_pengguna) {
                return ['ok' => false, 'status' => 403, 'message' => 'Anda tidak dapat menolak pengajuan yang diajukan oleh akun Anda sendiri.'];
            }

            if ((string) $locked->status_persetujuan !== 'menunggu') {
                return ['ok' => false, 'status' => 422, 'message' => 'Pengajuan perubahan ini sudah diproses sebelumnya.'];
            }

            $oldValues = [
                'status_persetujuan' => $locked->status_persetujuan,
                'id_pemeriksa' => $locked->id_pemeriksa,
                'catatan_keputusan' => $locked->catatan_keputusan,
            ];

            $this->markTargetRejected($locked, $reason);

            $locked->update([
                'status_persetujuan' => 'ditolak',
                'id_pemeriksa' => $actor->id_pengguna,
                'catatan_keputusan' => $reason,
                'waktu_diputuskan' => now(),
            ]);

            $this->auditLog->record(
                aksi: 'tolak_persetujuan_perubahan',
                modul: 'persetujuan',
                pelaku: $actor,
                tabelTarget: 'permintaan_persetujuan',
                idTarget: (int) $locked->id_persetujuan,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'jenis_aksi' => $locked->jenis_aksi,
                    'tabel_target' => $locked->tabel_target,
                    'id_target' => $locked->id_target,
                    'status_persetujuan' => $locked->status_persetujuan,
                    'id_pemeriksa' => $locked->id_pemeriksa,
                    'catatan_keputusan' => $locked->catatan_keputusan,
                ],
                alamatIp: $request->ip()
            );

            return ['ok' => true, 'approval' => $locked];
        });

        if (! $result['ok']) {
            return $this->errorResponse($request, $result['message'], $result['status']);
        }

        /** @var PermintaanPersetujuan $updated */
        $updated = $result['approval']->load(['pengaju', 'pemeriksa']);
        $tz = AvailabilityService::OPERATIONAL_TZ;
        $formatted = $this->formatApprovalItem($updated, $tz, $this->loadTargetContext(collect([$updated])));
        $pendingCount = $this->pendingCount();
        $message = "Pengajuan {$formatted['code']} telah ditolak dengan alasan tercatat.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'approval' => $formatted,
                'pending_count' => $pendingCount,
            ]);
        }

        return redirect()->route('owner.approvals')->with('success', $message);
    }

    /**
     * @return array{ok: bool, status?: int, message?: string, applied?: array<string, mixed>}
     */
    private function applyApprovedProposal(PermintaanPersetujuan $approval): array
    {
        $usulan = is_array($approval->data_usulan) ? $approval->data_usulan : [];
        $aksi = (string) $approval->jenis_aksi;
        $targetId = $approval->id_target !== null ? (int) $approval->id_target : null;

        if ($aksi === 'ruangan_baru') {
            $ruangan = $targetId !== null
                ? Ruangan::query()->where('id_ruangan', $targetId)->lockForUpdate()->first()
                : null;

            if ($ruangan === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data ruangan target tidak ditemukan atau sudah dihapus.'];
            }

            $ruangan->update([
                'status_persetujuan' => 'disetujui',
                'alasan_penolakan' => null,
                'status_aktif' => array_key_exists('status_aktif', $usulan) ? (bool) $usulan['status_aktif'] : true,
                'versi' => (int) $ruangan->versi + 1,
            ]);

            return ['ok' => true, 'applied' => ['tabel' => 'ruangan', 'id' => $ruangan->id_ruangan, 'status_aktif' => (bool) $ruangan->status_aktif]];
        }

        if ($aksi === 'menu_baru') {
            $menu = $targetId !== null
                ? Menu::query()->where('id_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($menu === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data menu target tidak ditemukan atau sudah dihapus.'];
            }

            $menu->update([
                'status_persetujuan' => 'disetujui',
                'alasan_penolakan' => null,
                'status_tersedia' => array_key_exists('status_tersedia', $usulan) ? (bool) $usulan['status_tersedia'] : true,
                'versi' => (int) $menu->versi + 1,
            ]);

            return ['ok' => true, 'applied' => ['tabel' => 'menu', 'id' => $menu->id_menu, 'status_tersedia' => (bool) $menu->status_tersedia]];
        }

        if ($aksi === 'paket_menu_baru') {
            $paket = $targetId !== null
                ? PaketMenu::query()->where('id_paket_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($paket === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data paket menu target tidak ditemukan atau sudah dihapus.'];
            }

            $paket->update([
                'status_persetujuan' => 'disetujui',
                'alasan_penolakan' => null,
                'status_tersedia' => array_key_exists('status_tersedia', $usulan) ? (bool) $usulan['status_tersedia'] : true,
                'versi' => (int) $paket->versi + 1,
            ]);

            return ['ok' => true, 'applied' => ['tabel' => 'paket_menu', 'id' => $paket->id_paket_menu, 'status_tersedia' => (bool) $paket->status_tersedia]];
        }

        if ($aksi === 'akun_baru') {
            $pengguna = $targetId !== null
                ? Pengguna::query()->where('id_pengguna', $targetId)->lockForUpdate()->first()
                : null;

            if ($pengguna === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data akun target tidak ditemukan atau sudah dihapus.'];
            }

            $pengguna->update([
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'status_aktif' => true,
            ]);

            return ['ok' => true, 'applied' => ['tabel' => 'pengguna', 'id' => $pengguna->id_pengguna, 'status_aktif' => true]];
        }

        if ($aksi === 'ubah_tarif' || $aksi === 'ubah_ruangan') {
            $ruangan = $targetId !== null
                ? Ruangan::query()->where('id_ruangan', $targetId)->lockForUpdate()->first()
                : null;

            if ($ruangan === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data ruangan target tidak ditemukan atau sudah dihapus.'];
            }

            $oldPhoto = $ruangan->foto_ruangan;
            $updates = ['versi' => (int) $ruangan->versi + 1];
            if (isset($usulan['nama_ruangan']) && is_string($usulan['nama_ruangan']) && trim($usulan['nama_ruangan']) !== '') {
                $updates['nama_ruangan'] = trim($usulan['nama_ruangan']);
            }
            if (isset($usulan['jenis_ruangan']) && in_array($usulan['jenis_ruangan'], ['private', 'shared'], true)) {
                $updates['jenis_ruangan'] = $usulan['jenis_ruangan'];
            }
            if (isset($usulan['kapasitas']) && is_numeric($usulan['kapasitas']) && (int) $usulan['kapasitas'] > 0) {
                $updates['kapasitas'] = (int) $usulan['kapasitas'];
            }
            if (isset($usulan['harga_ruangan']) && is_numeric($usulan['harga_ruangan']) && (int) $usulan['harga_ruangan'] >= 0) {
                $updates['harga_ruangan'] = (int) $usulan['harga_ruangan'];
            }
            if (array_key_exists('deskripsi', $usulan) && (is_string($usulan['deskripsi']) || $usulan['deskripsi'] === null)) {
                $updates['deskripsi'] = $usulan['deskripsi'];
            }
            if (isset($usulan['foto_ruangan']) && is_string($usulan['foto_ruangan']) && trim($usulan['foto_ruangan']) !== '') {
                $updates['foto_ruangan'] = trim($usulan['foto_ruangan']);
            }
            if ($aksi === 'ubah_ruangan') {
                $updates['status_persetujuan'] = 'disetujui';
                $updates['alasan_penolakan'] = null;
                if (array_key_exists('status_aktif', $usulan)) {
                    $updates['status_aktif'] = (bool) $usulan['status_aktif'];
                }
            }

            $ruangan->update($updates);

            $tarifMap = [
                'per_jam' => ['key' => 'harga_ruangan', 'min' => 60, 'max' => 480],
                'sesi_4_jam' => ['key' => 'harga_sesi_4_jam', 'min' => 240, 'max' => 240],
                'seharian_8_jam' => ['key' => 'harga_seharian_8_jam', 'min' => 480, 'max' => 480],
            ];

            foreach ($tarifMap as $namaPaket => $cfg) {
                if (! isset($usulan[$cfg['key']]) || ! is_numeric($usulan[$cfg['key']])) {
                    continue;
                }

                $hargaBaru = (int) $usulan[$cfg['key']];
                $existingTarif = TarifRuangan::query()
                    ->where('id_ruangan', $ruangan->id_ruangan)
                    ->where('nama_paket', $namaPaket)
                    ->whereNull('berlaku_sampai')
                    ->first();

                if ($existingTarif !== null) {
                    $existingTarif->update([
                        'harga_tarif' => $hargaBaru,
                        'versi' => (int) $existingTarif->versi + 1,
                    ]);
                } else {
                    TarifRuangan::query()->create([
                        'id_ruangan' => $ruangan->id_ruangan,
                        'nama_paket' => $namaPaket,
                        'harga_tarif' => $hargaBaru,
                        'durasi_minimal' => $cfg['min'],
                        'durasi_maksimal' => $cfg['max'],
                        'berlaku_mulai' => now(),
                        'versi' => 1,
                    ]);
                }
            }

            if ($aksi === 'ubah_ruangan') {
                if ($ruangan->jenis_ruangan === 'shared' && isset($usulan['jumlah_kursi']) && is_numeric($usulan['jumlah_kursi'])) {
                    $targetSeats = max(1, (int) $usulan['jumlah_kursi']);
                    $existingSeats = KursiRuangan::query()
                        ->where('id_ruangan', $ruangan->id_ruangan)
                        ->orderBy('id_kursi')
                        ->get();
                    foreach ($existingSeats as $idx => $seat) {
                        $seat->update(['status_aktif' => ($idx + 1) <= $targetSeats]);
                    }
                    $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $ruangan->nama_ruangan) ?: 'S', 0, 1));
                    for ($i = $existingSeats->count() + 1; $i <= $targetSeats; $i++) {
                        $code = $prefix.$i;
                        while (KursiRuangan::query()->where('id_ruangan', $ruangan->id_ruangan)->where('kode_kursi', $code)->exists()) {
                            $code = $prefix.$i.'-'.random_int(10, 99);
                        }
                        KursiRuangan::query()->create([
                            'id_ruangan' => $ruangan->id_ruangan,
                            'kode_kursi' => $code,
                            'status_aktif' => true,
                        ]);
                    }
                }

                if (isset($usulan['fasilitas_ids']) && is_array($usulan['fasilitas_ids'])) {
                    $ruangan->fasilitas()->sync(array_values(array_unique(array_map('intval', $usulan['fasilitas_ids']))));
                }

                if (array_key_exists('bonuses', $usulan) && is_array($usulan['bonuses'])) {
                    MenuBonusRuangan::query()->where('id_ruangan', $ruangan->id_ruangan)->update(['status_aktif' => false]);
                    foreach ($usulan['bonuses'] as $row) {
                        $idMenu = (int) ($row['id_menu'] ?? 0);
                        $qty = (int) ($row['jumlah_bonus'] ?? 0);
                        if ($idMenu > 0 && $qty > 0) {
                            MenuBonusRuangan::query()->updateOrCreate(
                                ['id_ruangan' => $ruangan->id_ruangan, 'id_menu' => $idMenu],
                                ['jumlah_bonus' => $qty, 'status_aktif' => true]
                            );
                        }
                    }
                }

                if (isset($updates['foto_ruangan']) && filled($oldPhoto) && $oldPhoto !== $updates['foto_ruangan'] && Str::startsWith($oldPhoto, '/storage/')) {
                    Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
                }
            }

            return ['ok' => true, 'applied' => ['tabel' => 'ruangan', 'id' => $ruangan->id_ruangan, 'updates' => $updates]];
        }

        if ($aksi === 'hapus_ruangan') {
            $ruangan = $targetId !== null
                ? Ruangan::query()->where('id_ruangan', $targetId)->lockForUpdate()->first()
                : null;

            if ($ruangan === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data ruangan target tidak ditemukan atau sudah dihapus.'];
            }

            $ruangan->forceFill(['status_aktif' => false])->save();
            $ruangan->delete();

            return ['ok' => true, 'applied' => ['tabel' => 'ruangan', 'id' => $ruangan->id_ruangan, 'deleted' => true]];
        }

        if ($aksi === 'ubah_harga_menu' || $aksi === 'ubah_menu') {
            $menu = $targetId !== null
                ? Menu::query()->where('id_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($menu === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data menu target tidak ditemukan atau sudah dihapus.'];
            }

            $oldPhoto = $menu->foto_menu;
            $updates = ['versi' => (int) $menu->versi + 1];
            if (isset($usulan['id_kategori']) && is_numeric($usulan['id_kategori']) && (int) $usulan['id_kategori'] > 0) {
                $updates['id_kategori'] = (int) $usulan['id_kategori'];
            }
            if (isset($usulan['nama_menu']) && is_string($usulan['nama_menu']) && trim($usulan['nama_menu']) !== '') {
                $updates['nama_menu'] = trim($usulan['nama_menu']);
            }
            if (isset($usulan['harga']) && is_numeric($usulan['harga']) && (int) $usulan['harga'] >= 0) {
                $updates['harga'] = (int) $usulan['harga'];
            }
            if (array_key_exists('harga_promo', $usulan)) {
                $updates['harga_promo'] = is_numeric($usulan['harga_promo']) ? (int) $usulan['harga_promo'] : null;
            }
            if (array_key_exists('deskripsi', $usulan) && (is_string($usulan['deskripsi']) || $usulan['deskripsi'] === null)) {
                $updates['deskripsi'] = $usulan['deskripsi'];
            }
            if (isset($usulan['foto_menu']) && is_string($usulan['foto_menu']) && trim($usulan['foto_menu']) !== '') {
                $updates['foto_menu'] = trim($usulan['foto_menu']);
            }
            if ($aksi === 'ubah_menu') {
                $updates['status_persetujuan'] = 'disetujui';
                $updates['alasan_penolakan'] = null;
                if (array_key_exists('status_tersedia', $usulan)) {
                    $updates['status_tersedia'] = (bool) $usulan['status_tersedia'];
                }
                if (array_key_exists('tampil_beranda', $usulan)) {
                    $updates['tampil_beranda'] = (bool) $usulan['tampil_beranda'];
                }
            }

            $menu->update($updates);

            if (isset($updates['foto_menu']) && filled($oldPhoto) && $oldPhoto !== $updates['foto_menu'] && Str::startsWith($oldPhoto, '/storage/')) {
                Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
            }

            return ['ok' => true, 'applied' => ['tabel' => 'menu', 'id' => $menu->id_menu, 'updates' => $updates]];
        }

        if ($aksi === 'hapus_menu') {
            $menu = $targetId !== null
                ? Menu::query()->where('id_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($menu === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data menu target tidak ditemukan atau sudah dihapus.'];
            }

            MenuBonusRuangan::query()->where('id_menu', $menu->id_menu)->update(['status_aktif' => false]);
            $menu->forceFill(['status_tersedia' => false])->save();
            $menu->delete();

            return ['ok' => true, 'applied' => ['tabel' => 'menu', 'id' => $menu->id_menu, 'deleted' => true]];
        }

        if ($aksi === 'ubah_harga_paket' || $aksi === 'ubah_paket_menu') {
            $paket = $targetId !== null
                ? PaketMenu::query()->where('id_paket_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($paket === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data paket menu target tidak ditemukan atau sudah dihapus.'];
            }

            $oldPhoto = $paket->foto_paket;
            $updates = ['versi' => (int) $paket->versi + 1];
            if (isset($usulan['id_kategori']) && is_numeric($usulan['id_kategori']) && (int) $usulan['id_kategori'] > 0) {
                $updates['id_kategori'] = (int) $usulan['id_kategori'];
            }
            if (isset($usulan['nama_paket']) && is_string($usulan['nama_paket']) && trim($usulan['nama_paket']) !== '') {
                $updates['nama_paket'] = trim($usulan['nama_paket']);
            }
            if (isset($usulan['harga']) && is_numeric($usulan['harga']) && (int) $usulan['harga'] >= 0) {
                $updates['harga'] = (int) $usulan['harga'];
            }
            if (array_key_exists('harga_promo', $usulan)) {
                $updates['harga_promo'] = is_numeric($usulan['harga_promo']) ? (int) $usulan['harga_promo'] : null;
            }
            if (array_key_exists('deskripsi', $usulan) && (is_string($usulan['deskripsi']) || $usulan['deskripsi'] === null)) {
                $updates['deskripsi'] = $usulan['deskripsi'];
            }
            if (isset($usulan['foto_paket']) && is_string($usulan['foto_paket']) && trim($usulan['foto_paket']) !== '') {
                $updates['foto_paket'] = trim($usulan['foto_paket']);
            }
            if ($aksi === 'ubah_paket_menu') {
                $updates['status_persetujuan'] = 'disetujui';
                $updates['alasan_penolakan'] = null;
                if (array_key_exists('status_tersedia', $usulan)) {
                    $updates['status_tersedia'] = (bool) $usulan['status_tersedia'];
                }
                if (array_key_exists('tampil_beranda', $usulan)) {
                    $updates['tampil_beranda'] = (bool) $usulan['tampil_beranda'];
                }
            }

            $paket->update($updates);

            if ($aksi === 'ubah_paket_menu' && isset($usulan['items']) && is_array($usulan['items'])) {
                DetailPaketMenu::query()->where('id_paket_menu', $paket->id_paket_menu)->delete();
                foreach ($usulan['items'] as $row) {
                    $idMenu = (int) ($row['id_menu'] ?? 0);
                    $qty = (int) ($row['jumlah'] ?? 0);
                    if ($idMenu > 0 && $qty > 0) {
                        DetailPaketMenu::query()->create([
                            'id_paket_menu' => $paket->id_paket_menu,
                            'id_menu' => $idMenu,
                            'jumlah' => $qty,
                        ]);
                    }
                }
            }

            if (isset($updates['foto_paket']) && filled($oldPhoto) && $oldPhoto !== $updates['foto_paket'] && Str::startsWith($oldPhoto, '/storage/')) {
                Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
            }

            return ['ok' => true, 'applied' => ['tabel' => 'paket_menu', 'id' => $paket->id_paket_menu, 'updates' => $updates]];
        }

        if ($aksi === 'hapus_paket_menu') {
            $paket = $targetId !== null
                ? PaketMenu::query()->where('id_paket_menu', $targetId)->lockForUpdate()->first()
                : null;

            if ($paket === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data paket menu target tidak ditemukan atau sudah dihapus.'];
            }

            $paket->forceFill(['status_tersedia' => false])->save();
            $paket->delete();

            return ['ok' => true, 'applied' => ['tabel' => 'paket_menu', 'id' => $paket->id_paket_menu, 'deleted' => true]];
        }

        if ($aksi === 'ubah_peran') {
            $pengguna = $targetId !== null
                ? Pengguna::query()->where('id_pengguna', $targetId)->lockForUpdate()->first()
                : null;

            if ($pengguna === null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Data pengguna target tidak ditemukan.'];
            }

            $validRoles = [
                Pengguna::PERAN_OWNER,
                Pengguna::PERAN_SUPERADMIN,
                Pengguna::PERAN_ADMIN,
                Pengguna::PERAN_FINANCE,
                Pengguna::PERAN_KASIR,
                Pengguna::PERAN_PELANGGAN,
            ];

            if (isset($usulan['peran']) && is_string($usulan['peran']) && in_array($usulan['peran'], $validRoles, true)) {
                $pengguna->update(['peran' => $usulan['peran']]);
            }

            return ['ok' => true, 'applied' => ['tabel' => 'pengguna', 'id' => $pengguna->id_pengguna, 'peran' => $pengguna->peran]];
        }

        return ['ok' => true, 'applied' => ['tabel' => $approval->tabel_target, 'id' => $targetId]];
    }

    private function markTargetRejected(PermintaanPersetujuan $approval, string $reason): void
    {
        $aksi = (string) $approval->jenis_aksi;
        $targetId = $approval->id_target !== null ? (int) $approval->id_target : null;

        if ($targetId === null) {
            return;
        }

        if ($aksi === 'ruangan_baru') {
            Ruangan::query()
                ->where('id_ruangan', $targetId)
                ->update([
                    'status_persetujuan' => 'ditolak',
                    'alasan_penolakan' => $reason,
                    'status_aktif' => false,
                ]);
        } elseif ($aksi === 'menu_baru') {
            Menu::query()
                ->where('id_menu', $targetId)
                ->update([
                    'status_persetujuan' => 'ditolak',
                    'alasan_penolakan' => $reason,
                    'status_tersedia' => false,
                ]);
        } elseif ($aksi === 'paket_menu_baru') {
            PaketMenu::query()
                ->where('id_paket_menu', $targetId)
                ->update([
                    'status_persetujuan' => 'ditolak',
                    'alasan_penolakan' => $reason,
                    'status_tersedia' => false,
                ]);
        } elseif ($aksi === 'akun_baru') {
            Pengguna::query()
                ->where('id_pengguna', $targetId)
                ->update([
                    'status_persetujuan' => Pengguna::PERSETUJUAN_DITOLAK,
                    'status_aktif' => false,
                ]);
        }
    }

    /**
     * @param  Collection<int, PermintaanPersetujuan>  $rows
     * @return array{
     *   kategoriMap: Collection<int, string>,
     *   ruanganMap: Collection<int, Ruangan>,
     *   menuMap: Collection<int, Menu>,
     *   paketMap: Collection<int, PaketMenu>,
     *   penggunaMap: Collection<int, Pengguna>
     * }
     */
    private function loadTargetContext(Collection $rows): array
    {
        $kategoriMap = KategoriMenu::withTrashed()->pluck('nama_kategori', 'id_kategori');

        $ruanganIds = $rows->where('tabel_target', 'ruangan')->pluck('id_target')->filter()->unique()->values()->all();
        $menuIds = $rows->where('tabel_target', 'menu')->pluck('id_target')->filter()->unique()->values()->all();
        $paketIds = $rows->where('tabel_target', 'paket_menu')->pluck('id_target')->filter()->unique()->values()->all();
        $penggunaIds = $rows->where('tabel_target', 'pengguna')->pluck('id_target')->filter()->unique()->values()->all();

        return [
            'kategoriMap' => $kategoriMap,
            'ruanganMap' => ! empty($ruanganIds)
                ? Ruangan::withTrashed()->with(['tarif' => fn ($q) => $q->whereNull('berlaku_sampai')])->whereIn('id_ruangan', $ruanganIds)->get()->keyBy('id_ruangan')
                : collect(),
            'menuMap' => ! empty($menuIds)
                ? Menu::withTrashed()->whereIn('id_menu', $menuIds)->get()->keyBy('id_menu')
                : collect(),
            'paketMap' => ! empty($paketIds)
                ? PaketMenu::withTrashed()->whereIn('id_paket_menu', $paketIds)->get()->keyBy('id_paket_menu')
                : collect(),
            'penggunaMap' => ! empty($penggunaIds)
                ? Pengguna::withTrashed()->whereIn('id_pengguna', $penggunaIds)->get()->keyBy('id_pengguna')
                : collect(),
        ];
    }

    /**
     * @param  array{
     *   kategoriMap: Collection<int, string>,
     *   ruanganMap: Collection<int, Ruangan>,
     *   menuMap: Collection<int, Menu>,
     *   paketMap: Collection<int, PaketMenu>,
     *   penggunaMap: Collection<int, Pengguna>
     * }  $context
     * @return array<string, mixed>
     */
    private function formatApprovalItem(PermintaanPersetujuan $row, string $tz, array $context): array
    {
        $usulan = is_array($row->data_usulan) ? $row->data_usulan : [];

        $dataType = match ((string) $row->tabel_target) {
            'ruangan' => 'Ruangan',
            'menu' => 'Menu',
            'paket_menu' => 'Paket',
            'fasilitas' => 'Fasilitas',
            'pengguna' => 'Akun',
            default => ucfirst(str_replace('_', ' ', (string) $row->tabel_target)),
        };

        $isCreate = str_ends_with((string) $row->jenis_aksi, '_baru');
        $isDelete = str_starts_with((string) $row->jenis_aksi, 'hapus_');
        $action = $isCreate ? 'CREATE' : ($isDelete ? 'DELETE' : 'UPDATE');

        $targetModel = null;
        if ($row->id_target !== null) {
            $tid = (int) $row->id_target;
            $targetModel = match ((string) $row->tabel_target) {
                'ruangan' => $context['ruanganMap']->get($tid),
                'menu' => $context['menuMap']->get($tid),
                'paket_menu' => $context['paketMap']->get($tid),
                'pengguna' => $context['penggunaMap']->get($tid),
                default => null,
            };
        }

        $itemName = $usulan['nama_ruangan']
            ?? $usulan['nama_menu']
            ?? $usulan['nama_paket']
            ?? $usulan['nama']
            ?? null;

        if ($itemName === null && $targetModel !== null) {
            $itemName = $targetModel->nama_ruangan
                ?? $targetModel->nama_menu
                ?? $targetModel->nama_paket
                ?? $targetModel->nama
                ?? null;
        }

        $title = match ((string) $row->jenis_aksi) {
            'ruangan_baru' => 'Penambahan ruangan baru '.($itemName ?? ''),
            'ubah_ruangan' => 'Perubahan data ruangan '.($itemName ?? ''),
            'hapus_ruangan' => 'Penghapusan ruangan '.($itemName ?? ''),
            'menu_baru' => 'Penambahan menu baru '.($itemName ?? ''),
            'ubah_menu' => 'Perubahan data menu '.($itemName ?? ''),
            'hapus_menu' => 'Penghapusan menu '.($itemName ?? ''),
            'paket_menu_baru' => 'Penambahan paket menu baru '.($itemName ?? ''),
            'ubah_paket_menu' => 'Perubahan data paket menu '.($itemName ?? ''),
            'hapus_paket_menu' => 'Penghapusan paket menu '.($itemName ?? ''),
            'akun_baru' => 'Penambahan akun baru '.($itemName ?? ''),
            'ubah_tarif' => 'Perubahan tarif ruangan '.($itemName ?? ''),
            'ubah_harga_menu' => 'Perubahan harga menu '.($itemName ?? ''),
            'ubah_harga_paket' => 'Perubahan harga paket '.($itemName ?? ''),
            'ubah_peran' => 'Perubahan peran akun '.($itemName ?? ''),
            default => $row->alasan_pengajuan ?: ucfirst(str_replace('_', ' ', (string) $row->jenis_aksi)),
        };

        $statusLabel = match ((string) $row->status_persetujuan) {
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Pending',
        };

        $createdWib = $row->tanggal_dibuat?->copy()->timezone($tz)->locale('id');
        $decidedWib = $row->waktu_diputuskan?->copy()->timezone($tz)->locale('id');
        $requesterName = $row->pengaju?->nama ?? 'Admin';
        $requesterRole = $row->pengaju ? $row->pengaju->roleLabel() : 'Admin';
        $reviewerName = $row->pemeriksa?->nama ?? '';

        return [
            'id' => (int) $row->id_persetujuan,
            'code' => 'CHG-'.str_pad((string) $row->id_persetujuan, 3, '0', STR_PAD_LEFT),
            'data_type' => $dataType,
            'action' => $action,
            'jenis_aksi' => (string) $row->jenis_aksi,
            'requester' => "{$requesterName} ({$requesterRole})",
            'reviewer' => $reviewerName,
            'timestamp' => $createdWib ? $createdWib->translatedFormat('d M Y, H:i').' WIB' : '-',
            'decided_at' => $decidedWib ? $decidedWib->translatedFormat('d M Y, H:i').' WIB' : '',
            'date' => $createdWib ? $createdWib->format('Y-m-d') : '',
            'title' => trim((string) $title),
            'reason' => (string) ($row->alasan_pengajuan ?: '-'),
            'status' => $statusLabel,
            'decision_note' => (string) ($row->catatan_keputusan ?? ''),
            'reject_note' => $statusLabel === 'Ditolak' ? (string) ($row->catatan_keputusan ?? '') : '',
            'diffs' => $this->buildDiffs($usulan, $isCreate, $context['kategoriMap'], $targetModel),
            'approve_url' => route('owner.approvals.approve', ['permintaanPersetujuan' => $row->id_persetujuan]),
            'reject_url' => route('owner.approvals.reject', ['permintaanPersetujuan' => $row->id_persetujuan]),
        ];
    }

    /**
     * @param  array<string, mixed>  $usulan
     * @param  Collection<int, string>  $kategoriMap
     * @return array<int, array{field: string, old: string, new: string, changed: bool}>
     */
    private function buildDiffs(array $usulan, bool $isCreate, Collection $kategoriMap, mixed $targetModel): array
    {
        $labels = [
            'nama_ruangan' => 'Nama Ruangan',
            'nama_menu' => 'Nama Menu',
            'nama_paket' => 'Nama Paket',
            'nama' => 'Nama Akun',
            'peran' => 'Peran',
            'jenis_ruangan' => 'Jenis Ruangan',
            'kapasitas' => 'Kapasitas',
            'jumlah_kursi' => 'Jumlah Kursi',
            'harga_ruangan' => 'Harga per Jam',
            'harga_sesi_4_jam' => 'Tarif Sesi 4 Jam',
            'harga_seharian_8_jam' => 'Tarif Seharian 8 Jam',
            'harga' => 'Harga Normal',
            'harga_promo' => 'Harga Promo',
            'id_kategori' => 'Kategori',
            'deskripsi' => 'Deskripsi',
        ];

        $priceFields = ['harga_ruangan', 'harga_sesi_4_jam', 'harga_seharian_8_jam', 'harga', 'harga_promo'];
        $diffs = [];

        foreach ($labels as $key => $label) {
            if (! array_key_exists($key, $usulan) || $usulan[$key] === null || $usulan[$key] === '') {
                continue;
            }

            $newFormatted = $this->formatFieldValue($key, $usulan[$key], $priceFields, $kategoriMap);
            $oldFormatted = '—';

            if (! $isCreate) {
                $oldRaw = $this->extractCurrentFieldValue($targetModel, $key);
                $oldFormatted = $oldRaw !== null && $oldRaw !== ''
                    ? $this->formatFieldValue($key, $oldRaw, $priceFields, $kategoriMap)
                    : '-';
            }

            $diffs[] = [
                'field' => $label,
                'old' => $oldFormatted,
                'new' => $newFormatted,
                'changed' => $isCreate || $oldFormatted !== $newFormatted,
            ];
        }

        if (isset($usulan['items']) && is_array($usulan['items'])) {
            $diffs[] = [
                'field' => 'Isi Paket',
                'old' => $isCreate ? '—' : '-',
                'new' => count($usulan['items']).' item menu',
                'changed' => true,
            ];
        }

        if (empty($diffs)) {
            $diffs[] = [
                'field' => 'Data Usulan',
                'old' => '—',
                'new' => 'Tercatat pada sistem',
                'changed' => true,
            ];
        }

        return $diffs;
    }

    /**
     * @param  list<string>  $priceFields
     * @param  Collection<int, string>  $kategoriMap
     */
    private function formatFieldValue(string $key, mixed $value, array $priceFields, Collection $kategoriMap): string
    {
        if ($key === 'id_kategori') {
            return (string) ($kategoriMap->get((int) $value) ?? "Kategori #{$value}");
        }

        if (in_array($key, $priceFields, true)) {
            return 'Rp '.number_format((int) $value, 0, ',', '.');
        }

        if (is_array($value)) {
            return count($value).' item';
        }

        return (string) $value;
    }

    private function extractCurrentFieldValue(mixed $targetModel, string $key): mixed
    {
        if ($targetModel === null) {
            return null;
        }

        if ($targetModel instanceof Ruangan) {
            if ($key === 'harga_sesi_4_jam') {
                return $targetModel->tarif->firstWhere('nama_paket', 'sesi_4_jam')?->harga_tarif;
            }
            if ($key === 'harga_seharian_8_jam') {
                return $targetModel->tarif->firstWhere('nama_paket', 'seharian_8_jam')?->harga_tarif;
            }
        }

        return $targetModel->{$key} ?? null;
    }

    private function pendingCount(): int
    {
        return PermintaanPersetujuan::query()
            ->where('jenis_aksi', '!=', 'refund')
            ->where('status_persetujuan', 'menunggu')
            ->count();
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
            ], $status);
        }

        return redirect()->route('owner.approvals')->withErrors(['approval' => $message]);
    }
}
