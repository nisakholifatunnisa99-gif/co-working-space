<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\JamOperasionalRuangan;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PermintaanPersetujuan;
use App\Models\Ruangan;
use App\Models\TarifRuangan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SpaceController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $ruangans = Ruangan::query()
            ->with([
                'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
                'fasilitas',
            ])
            ->withCount([
                'kursi as kursi_aktif_count' => fn ($q) => $q->where('status_aktif', true),
            ])
            ->orderByDesc('id_ruangan')
            ->get();

        $pendingApprovals = PermintaanPersetujuan::query()
            ->where('tabel_target', 'ruangan')
            ->where('status_persetujuan', 'menunggu')
            ->orderByDesc('id_persetujuan')
            ->get()
            ->groupBy('id_target');

        $spaces = $ruangans->map(function (Ruangan $ruangan) use ($pendingApprovals): array {
            $perJam = $ruangan->tarif->firstWhere('nama_paket', 'per_jam') ?? $ruangan->tarif->first();
            $hourlyPrice = $perJam ? (int) $perJam->harga_tarif : (int) ($ruangan->harga_ruangan ?? 0);

            $seatCount = $ruangan->jenis_ruangan === 'shared'
                ? max(1, (int) ($ruangan->kursi_aktif_count ?: $ruangan->kapasitas))
                : (int) $ruangan->kapasitas;

            $desc = filled($ruangan->deskripsi)
                ? $ruangan->deskripsi
                : ($ruangan->fasilitas->pluck('nama_fasilitas')->take(3)->implode(', ') ?: 'Ruangan coworking Pangrango Space');

            $pendingList = $pendingApprovals->get($ruangan->id_ruangan, collect());
            $pendingAction = $pendingList->first()?->jenis_aksi;
            $pendingLabel = match ($pendingAction) {
                'hapus_ruangan' => 'Menunggu Hapus Owner',
                'ubah_ruangan', 'ubah_tarif' => 'Menunggu Edit Owner',
                'ruangan_baru' => 'Menunggu Owner',
                default => null,
            };

            return [
                'id' => $ruangan->id_ruangan,
                'name' => $ruangan->nama_ruangan,
                'category' => $ruangan->jenis_ruangan === 'private' ? 'Private' : 'Shared',
                'seats' => $seatCount,
                'capacity_label' => $ruangan->jenis_ruangan === 'shared'
                    ? "{$seatCount} Kursi"
                    : "{$ruangan->kapasitas} Orang",
                'price' => $hourlyPrice,
                'desc' => $desc,
                'image' => $this->resolveImageUrl($ruangan->foto_ruangan, $ruangan->jenis_ruangan === 'private' ? 'images/private.jpg' : 'images/share.jpg'),
                'status_aktif' => (bool) $ruangan->status_aktif,
                'status_persetujuan' => (string) $ruangan->status_persetujuan,
                'pending_label' => $pendingLabel,
                'edit_url' => route('admin.spaces.edit', $ruangan),
                'deactivate_url' => route('admin.spaces.deactivate', $ruangan),
                'activate_url' => route('admin.spaces.activate', $ruangan),
                'delete_url' => route('admin.spaces.destroy', $ruangan),
            ];
        })->values()->all();

        return view('admin.spaces', [
            'spaces' => $spaces,
        ]);
    }

    public function create(): View
    {
        return view('admin.spaces-form', $this->formData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSpace($request, isEdit: false);
        $admin = $request->user();

        $photoPath = null;
        if ($request->hasFile('foto_ruangan')) {
            $stored = $request->file('foto_ruangan')->store('ruangan', 'public');
            $photoPath = '/storage/'.$stored;
        }

        $ruangan = DB::transaction(function () use ($validated, $admin, $photoPath): Ruangan {
            $slug = $this->generateUniqueSlug($validated['nama_ruangan']);
            $jenis = $validated['jenis_ruangan'];
            $jumlahKursi = $jenis === 'shared'
                ? max(1, (int) ($validated['jumlah_kursi'] ?? $validated['kapasitas'] ?? 1))
                : max(1, (int) ($validated['kapasitas'] ?? 1));
            $kapasitas = $jenis === 'shared'
                ? $jumlahKursi
                : max(1, (int) ($validated['kapasitas'] ?? 1));

            $ruangan = Ruangan::query()->create([
                'nama_ruangan' => $validated['nama_ruangan'],
                'slug' => $slug,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'jenis_ruangan' => $jenis,
                'kapasitas' => $kapasitas,
                'harga_ruangan' => (int) $validated['harga_ruangan'],
                'foto_ruangan' => $photoPath,
                // Sesuai CHECK constraint chk_ruangan_aktif_disetujui: ruangan baru menunggu persetujuan Owner
                'status_persetujuan' => 'menunggu',
                'status_aktif' => false,
                'id_pengaju' => $admin->id_pengguna,
                'versi' => 1,
            ]);

            $this->syncTariffs(
                $ruangan,
                (int) $validated['harga_ruangan'],
                isset($validated['harga_sesi_4_jam']) && $validated['harga_sesi_4_jam'] !== '' ? (int) $validated['harga_sesi_4_jam'] : null,
                isset($validated['harga_seharian_8_jam']) && $validated['harga_seharian_8_jam'] !== '' ? (int) $validated['harga_seharian_8_jam'] : null,
            );

            // Jadwal operasional default (Senin-Minggu 08:00-22:00) agar siap dibooking setelah disetujui
            for ($day = 0; $day <= 6; $day++) {
                JamOperasionalRuangan::query()->create([
                    'id_ruangan' => $ruangan->id_ruangan,
                    'hari_dalam_minggu' => $day,
                    'jam_buka' => '08:00:00',
                    'jam_tutup' => '22:00:00',
                    'status_buka' => true,
                ]);
            }

            if ($jenis === 'shared') {
                $this->syncSharedSeats($ruangan, $jumlahKursi);
            }

            $facilityIds = array_values(array_unique(array_map('intval', $validated['fasilitas'] ?? [])));
            if (! empty($facilityIds)) {
                $ruangan->fasilitas()->sync($facilityIds);
            }

            $this->syncBonuses($ruangan, $validated['bonuses'] ?? []);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'ruangan_baru',
                'tabel_target' => 'ruangan',
                'id_target' => $ruangan->id_ruangan,
                'data_usulan' => [
                    'nama_ruangan' => $ruangan->nama_ruangan,
                    'jenis_ruangan' => $ruangan->jenis_ruangan,
                    'kapasitas' => $ruangan->kapasitas,
                    'jumlah_kursi' => $jumlahKursi,
                    'harga_ruangan' => $ruangan->harga_ruangan,
                    'harga_sesi_4_jam' => $validated['harga_sesi_4_jam'] ?? null,
                    'harga_seharian_8_jam' => $validated['harga_seharian_8_jam'] ?? null,
                    'fasilitas_ids' => $facilityIds,
                    'status_aktif' => array_key_exists('status_aktif', $validated) ? (bool) $validated['status_aktif'] : true,
                ],
                'versi_data' => 1,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => filled($validated['alasan_pengajuan'] ?? null)
                    ? $validated['alasan_pengajuan']
                    : "Pengajuan penambahan ruangan baru {$ruangan->nama_ruangan}",
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'tambah_ruangan',
                modul: 'ruangan',
                pelaku: $admin,
                tabelTarget: 'ruangan',
                idTarget: $ruangan->id_ruangan,
                nilaiBaru: $ruangan->only([
                    'nama_ruangan',
                    'jenis_ruangan',
                    'kapasitas',
                    'harga_ruangan',
                    'status_persetujuan',
                    'status_aktif',
                ]),
            );

            return $ruangan;
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', "Ruangan \"{$ruangan->nama_ruangan}\" berhasil ditambahkan dan dikirim untuk persetujuan Owner.");
    }

    public function edit(Ruangan $ruangan): View
    {
        $ruangan->load([
            'tarif' => fn ($q) => $q->whereNull('berlaku_sampai'),
            'fasilitas',
            'menuBonus' => fn ($q) => $q->where('status_aktif', true)->with('menu'),
            'kursi' => fn ($q) => $q->where('status_aktif', true),
        ]);

        return view('admin.spaces-form', $this->formData($ruangan));
    }

    public function update(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $validated = $this->validateSpace($request, isEdit: true);
        $admin = $request->user();

        $oldPhoto = $ruangan->foto_ruangan;
        $uploadedPhotoPath = null;
        if ($request->hasFile('foto_ruangan')) {
            $stored = $request->file('foto_ruangan')->store('ruangan', 'public');
            $uploadedPhotoPath = '/storage/'.$stored;
        }

        $jenis = $validated['jenis_ruangan'];
        $jumlahKursi = $jenis === 'shared'
            ? max(1, (int) ($validated['jumlah_kursi'] ?? $validated['kapasitas'] ?? 1))
            : max(1, (int) ($validated['kapasitas'] ?? 1));
        $kapasitas = $jenis === 'shared'
            ? $jumlahKursi
            : max(1, (int) ($validated['kapasitas'] ?? 1));
        $facilityIds = array_values(array_unique(array_map('intval', $validated['fasilitas'] ?? [])));
        $sesi4 = isset($validated['harga_sesi_4_jam']) && $validated['harga_sesi_4_jam'] !== '' ? (int) $validated['harga_sesi_4_jam'] : null;
        $seharian8 = isset($validated['harga_seharian_8_jam']) && $validated['harga_seharian_8_jam'] !== '' ? (int) $validated['harga_seharian_8_jam'] : null;
        $bonuses = collect($validated['bonuses'] ?? [])
            ->filter(fn ($row) => is_array($row) && (int) ($row['id_menu'] ?? 0) > 0 && (int) ($row['jumlah_bonus'] ?? 0) > 0)
            ->map(fn ($row) => ['id_menu' => (int) $row['id_menu'], 'jumlah_bonus' => (int) $row['jumlah_bonus']])
            ->values()
            ->all();

        // Jika ruangan masih baru & belum disetujui Owner, perbarui draf sekaligus payload pengajuan ruangan_baru
        if ($ruangan->status_persetujuan === 'menunggu') {
            $newPhotoPath = $uploadedPhotoPath ?? $oldPhoto;

            DB::transaction(function () use ($validated, $ruangan, $admin, $newPhotoPath, $jenis, $jumlahKursi, $kapasitas, $facilityIds, $sesi4, $seharian8, $bonuses): void {
                $oldValues = $ruangan->only(['nama_ruangan', 'deskripsi', 'jenis_ruangan', 'kapasitas', 'harga_ruangan', 'status_aktif', 'versi']);

                $ruangan->update([
                    'nama_ruangan' => $validated['nama_ruangan'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'jenis_ruangan' => $jenis,
                    'kapasitas' => $kapasitas,
                    'harga_ruangan' => (int) $validated['harga_ruangan'],
                    'foto_ruangan' => $newPhotoPath,
                    'status_aktif' => false,
                    'versi' => (int) $ruangan->versi + 1,
                ]);

                $this->syncTariffs($ruangan, (int) $validated['harga_ruangan'], $sesi4, $seharian8);

                if ($jenis === 'shared') {
                    $this->syncSharedSeats($ruangan, $jumlahKursi);
                }

                $ruangan->fasilitas()->sync($facilityIds);
                $this->syncBonuses($ruangan, $bonuses);

                PermintaanPersetujuan::query()
                    ->where('tabel_target', 'ruangan')
                    ->where('id_target', $ruangan->id_ruangan)
                    ->where('status_persetujuan', 'menunggu')
                    ->update([
                        'data_usulan' => [
                            'nama_ruangan' => $ruangan->nama_ruangan,
                            'deskripsi' => $ruangan->deskripsi,
                            'jenis_ruangan' => $ruangan->jenis_ruangan,
                            'kapasitas' => $ruangan->kapasitas,
                            'jumlah_kursi' => $jumlahKursi,
                            'harga_ruangan' => $ruangan->harga_ruangan,
                            'harga_sesi_4_jam' => $sesi4,
                            'harga_seharian_8_jam' => $seharian8,
                            'fasilitas_ids' => $facilityIds,
                            'bonuses' => $bonuses,
                        ],
                        'versi_data' => $ruangan->versi,
                    ]);

                $this->auditLog->record(
                    aksi: 'ubah_draf_ruangan',
                    modul: 'ruangan',
                    pelaku: $admin,
                    tabelTarget: 'ruangan',
                    idTarget: $ruangan->id_ruangan,
                    nilaiLama: $oldValues,
                    nilaiBaru: $ruangan->only(['nama_ruangan', 'deskripsi', 'jenis_ruangan', 'kapasitas', 'harga_ruangan', 'versi']),
                );
            });

            if ($uploadedPhotoPath !== null && filled($oldPhoto) && Str::startsWith($oldPhoto, '/storage/')) {
                Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
            }

            return redirect()
                ->route('admin.spaces')
                ->with('success', "Perubahan ruangan \"{$ruangan->nama_ruangan}\" telah disimpan dan menunggu persetujuan Owner.");
        }

        // Ruangan yang sudah disetujui/ditolak: perubahan wajib menunggu persetujuan Owner (tidak langsung menimpa data live)
        $proposalData = [
            'nama_ruangan' => $validated['nama_ruangan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'jenis_ruangan' => $jenis,
            'kapasitas' => $kapasitas,
            'jumlah_kursi' => $jumlahKursi,
            'harga_ruangan' => (int) $validated['harga_ruangan'],
            'harga_sesi_4_jam' => $sesi4,
            'harga_seharian_8_jam' => $seharian8,
            'fasilitas_ids' => $facilityIds,
            'bonuses' => $bonuses,
            'status_aktif' => (bool) ($validated['status_aktif'] ?? $ruangan->status_aktif),
        ];
        if ($uploadedPhotoPath !== null) {
            $proposalData['foto_ruangan'] = $uploadedPhotoPath;
        }

        $reason = filled($validated['alasan_pengajuan'] ?? null)
            ? (string) $validated['alasan_pengajuan']
            : "Pengajuan perubahan data ruangan {$ruangan->nama_ruangan}";

        DB::transaction(function () use ($ruangan, $admin, $proposalData, $reason): void {
            $existingPending = PermintaanPersetujuan::query()
                ->where('tabel_target', 'ruangan')
                ->where('id_target', $ruangan->id_ruangan)
                ->where('jenis_aksi', 'ubah_ruangan')
                ->where('status_persetujuan', 'menunggu')
                ->lockForUpdate()
                ->first();

            if ($existingPending !== null) {
                $existingPending->update([
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $ruangan->versi,
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            } else {
                PermintaanPersetujuan::query()->create([
                    'jenis_aksi' => 'ubah_ruangan',
                    'tabel_target' => 'ruangan',
                    'id_target' => $ruangan->id_ruangan,
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $ruangan->versi,
                    'status_persetujuan' => 'menunggu',
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            }

            $this->auditLog->record(
                aksi: 'ajukan_ubah_ruangan',
                modul: 'ruangan',
                pelaku: $admin,
                tabelTarget: 'ruangan',
                idTarget: $ruangan->id_ruangan,
                nilaiLama: $ruangan->only(['nama_ruangan', 'deskripsi', 'jenis_ruangan', 'kapasitas', 'harga_ruangan', 'status_aktif']),
                nilaiBaru: $proposalData,
            );
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', "Perubahan ruangan \"{$ruangan->nama_ruangan}\" telah dikirim dan menunggu persetujuan Owner.");
    }

    public function deactivate(Request $request, Ruangan $ruangan): JsonResponse|RedirectResponse
    {
        if (! $ruangan->status_aktif) {
            $message = "Ruangan {$ruangan->nama_ruangan} sudah dalam status nonaktif.";

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'id' => (int) $ruangan->id_ruangan, 'status_aktif' => false, 'message' => $message]);
            }

            return redirect()->route('admin.spaces')->with('success', $message);
        }

        $ruangan->update(['status_aktif' => false]);

        $this->auditLog->record(
            aksi: 'nonaktifkan_ruangan',
            modul: 'ruangan',
            pelaku: $request->user(),
            tabelTarget: 'ruangan',
            idTarget: $ruangan->id_ruangan,
            nilaiLama: ['status_aktif' => true],
            nilaiBaru: ['status_aktif' => false],
        );

        $message = "Ruangan {$ruangan->nama_ruangan} berhasil dinonaktifkan.";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => (int) $ruangan->id_ruangan, 'status_aktif' => false, 'message' => $message]);
        }

        return redirect()->route('admin.spaces')->with('success', $message);
    }

    public function activate(Request $request, Ruangan $ruangan): JsonResponse|RedirectResponse
    {
        if ($ruangan->status_persetujuan !== 'disetujui') {
            $message = "Ruangan {$ruangan->nama_ruangan} belum disetujui Owner sehingga belum dapat diaktifkan.";

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('admin.spaces')->with('warning', $message);
        }

        $ruangan->update(['status_aktif' => true]);

        $this->auditLog->record(
            aksi: 'aktifkan_ruangan',
            modul: 'ruangan',
            pelaku: $request->user(),
            tabelTarget: 'ruangan',
            idTarget: $ruangan->id_ruangan,
            nilaiLama: ['status_aktif' => false],
            nilaiBaru: ['status_aktif' => true],
        );

        $message = "Ruangan {$ruangan->nama_ruangan} berhasil diaktifkan kembali.";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => (int) $ruangan->id_ruangan, 'status_aktif' => true, 'message' => $message]);
        }

        return redirect()->route('admin.spaces')->with('success', $message);
    }

    public function destroy(Request $request, Ruangan $ruangan): RedirectResponse
    {
        $admin = $request->user();
        $nama = $ruangan->nama_ruangan;

        $alreadyPending = PermintaanPersetujuan::query()
            ->where('tabel_target', 'ruangan')
            ->where('id_target', $ruangan->id_ruangan)
            ->where('jenis_aksi', 'hapus_ruangan')
            ->where('status_persetujuan', 'menunggu')
            ->exists();

        if ($alreadyPending) {
            return redirect()
                ->route('admin.spaces')
                ->with('warning', "Pengajuan penghapusan ruangan \"{$nama}\" sudah dikirim dan sedang menunggu persetujuan Owner.");
        }

        $reason = filled($request->input('alasan_pengajuan'))
            ? Str::limit(trim((string) $request->input('alasan_pengajuan')), 255, '')
            : "Pengajuan penghapusan ruangan {$nama}";

        DB::transaction(function () use ($ruangan, $admin, $reason): void {
            $snapshot = $ruangan->only(['nama_ruangan', 'jenis_ruangan', 'kapasitas', 'harga_ruangan', 'status_aktif']);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'hapus_ruangan',
                'tabel_target' => 'ruangan',
                'id_target' => $ruangan->id_ruangan,
                'data_usulan' => $snapshot,
                'versi_data' => (int) $ruangan->versi,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => $reason,
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'ajukan_hapus_ruangan',
                modul: 'ruangan',
                pelaku: $admin,
                tabelTarget: 'ruangan',
                idTarget: $ruangan->id_ruangan,
                nilaiLama: $snapshot,
            );
        });

        return redirect()
            ->route('admin.spaces')
            ->with('success', "Pengajuan penghapusan ruangan \"{$nama}\" telah dikirim dan menunggu persetujuan Owner.");
    }

    private function validateSpace(Request $request, bool $isEdit): array
    {
        $this->normalizePriceFields($request, ['harga_ruangan', 'harga_sesi_4_jam', 'harga_seharian_8_jam']);

        return $request->validate([
            'nama_ruangan' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'jenis_ruangan' => ['required', 'in:private,shared'],
            'kapasitas' => ['required_if:jenis_ruangan,private', 'nullable', 'integer', 'min:1', 'max:200'],
            'jumlah_kursi' => ['required_if:jenis_ruangan,shared', 'nullable', 'integer', 'min:1', 'max:200'],
            'harga_ruangan' => ['required', 'integer', 'min:0'],
            'harga_sesi_4_jam' => ['nullable', 'integer', 'min:0'],
            'harga_seharian_8_jam' => ['nullable', 'integer', 'min:0'],
            'foto_ruangan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['integer', 'exists:fasilitas,id_fasilitas'],
            'bonuses' => ['nullable', 'array'],
            'bonuses.*.id_menu' => ['required', 'integer', 'exists:menu,id_menu'],
            'bonuses.*.jumlah_bonus' => ['required', 'integer', 'min:1', 'max:50'],
            'status_aktif' => [$isEdit ? 'nullable' : 'nullable', 'boolean'],
            'alasan_pengajuan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_ruangan.required' => 'Nama ruangan wajib diisi.',
            'jenis_ruangan.required' => 'Jenis ruangan wajib dipilih.',
            'jenis_ruangan.in' => 'Jenis ruangan harus Private atau Shared.',
            'kapasitas.required_if' => 'Kapasitas ruangan wajib diisi untuk ruangan Private.',
            'kapasitas.min' => 'Kapasitas minimal 1 orang.',
            'jumlah_kursi.required_if' => 'Jumlah kursi wajib diisi untuk ruangan Shared.',
            'jumlah_kursi.min' => 'Jumlah kursi minimal 1 kursi.',
            'harga_ruangan.required' => 'Harga sewa per jam wajib diisi.',
            'harga_ruangan.min' => 'Harga sewa tidak boleh negatif.',
            'foto_ruangan.image' => 'File foto ruangan harus berupa gambar (JPG, PNG, atau WEBP).',
        ]);
    }

    private function formData(?Ruangan $ruangan): array
    {
        $facilityOptions = Fasilitas::query()
            ->orderBy('nama_fasilitas')
            ->get(['id_fasilitas', 'nama_fasilitas']);

        $menuOptions = Menu::query()
            ->orderBy('nama_menu')
            ->get(['id_menu', 'nama_menu', 'status_persetujuan']);

        $activeRates = $ruangan ? $ruangan->tarif->keyBy('nama_paket') : collect();
        $perJam = $activeRates->get('per_jam')?->harga_tarif ?? $ruangan?->harga_ruangan;
        $sesi4 = $activeRates->get('sesi_4_jam')?->harga_tarif;
        $seharian8 = $activeRates->get('seharian_8_jam')?->harga_tarif;

        $selectedFacilities = old('fasilitas') !== null
            ? array_map('intval', (array) old('fasilitas'))
            : ($ruangan ? $ruangan->fasilitas->pluck('id_fasilitas')->map(fn ($id) => (int) $id)->values()->all() : []);

        $initialBonuses = old('bonuses') !== null
            ? collect((array) old('bonuses'))->map(function (array $row) use ($menuOptions): array {
                $idMenu = (int) ($row['id_menu'] ?? 0);
                $menu = $menuOptions->firstWhere('id_menu', $idMenu);

                return [
                    'id_menu' => $idMenu,
                    'name' => $menu?->nama_menu ?? 'Menu #'.$idMenu,
                    'qty' => max(1, (int) ($row['jumlah_bonus'] ?? 1)),
                ];
            })->filter(fn (array $b) => $b['id_menu'] > 0)->values()->all()
            : ($ruangan
                ? $ruangan->menuBonus->filter(fn ($b) => $b->menu !== null)->map(fn ($b): array => [
                    'id_menu' => (int) $b->id_menu,
                    'name' => $b->menu->nama_menu,
                    'qty' => max(1, (int) $b->jumlah_bonus),
                ])->values()->all()
                : []);

        $seatCount = $ruangan
            ? ($ruangan->jenis_ruangan === 'shared'
                ? max(1, (int) ($ruangan->kursi->count() ?: $ruangan->kapasitas))
                : (int) $ruangan->kapasitas)
            : null;

        return [
            'ruangan' => $ruangan,
            'isEdit' => $ruangan !== null,
            'facilityOptions' => $facilityOptions,
            'menuOptions' => $menuOptions,
            'selectedFacilities' => $selectedFacilities,
            'initialBonuses' => $initialBonuses,
            'hourlyPrice' => $perJam,
            'sesi4Price' => $sesi4,
            'seharian8Price' => $seharian8,
            'seatCount' => $seatCount,
            'photoPreviewUrl' => $ruangan && filled($ruangan->foto_ruangan)
                ? $this->resolveImageUrl($ruangan->foto_ruangan, 'images/share.jpg')
                : '',
        ];
    }

    private function syncTariffs(Ruangan $ruangan, int $perJam, ?int $sesi4, ?int $seharian8): void
    {
        $definitions = [
            'per_jam' => ['price' => $perJam, 'min' => 60, 'max' => 480],
            'sesi_4_jam' => ['price' => $sesi4, 'min' => 240, 'max' => 240],
            'seharian_8_jam' => ['price' => $seharian8, 'min' => 480, 'max' => 480],
        ];

        $now = now();

        foreach ($definitions as $paket => $cfg) {
            $active = TarifRuangan::query()
                ->where('id_ruangan', $ruangan->id_ruangan)
                ->where('nama_paket', $paket)
                ->whereNull('berlaku_sampai')
                ->first();

            if ($cfg['price'] === null) {
                if ($active !== null) {
                    $active->update(['berlaku_sampai' => $now]);
                }

                continue;
            }

            if ($active !== null && (int) $active->harga_tarif === $cfg['price']) {
                continue;
            }

            $nextVersion = 1;
            if ($active !== null) {
                $nextVersion = (int) $active->versi + 1;
                $active->update(['berlaku_sampai' => $now]);
            } else {
                $maxVersion = (int) TarifRuangan::query()
                    ->where('id_ruangan', $ruangan->id_ruangan)
                    ->where('nama_paket', $paket)
                    ->max('versi');
                if ($maxVersion > 0) {
                    $nextVersion = $maxVersion + 1;
                }
            }

            TarifRuangan::query()->create([
                'id_ruangan' => $ruangan->id_ruangan,
                'nama_paket' => $paket,
                'harga_tarif' => $cfg['price'],
                'durasi_minimal' => $cfg['min'],
                'durasi_maksimal' => $cfg['max'],
                'berlaku_mulai' => $now,
                'berlaku_sampai' => null,
                'versi' => $nextVersion,
            ]);
        }
    }

    private function syncSharedSeats(Ruangan $ruangan, int $targetCount): void
    {
        $targetCount = max(1, $targetCount);
        $existingSeats = KursiRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->orderBy('id_kursi')
            ->get();

        $activeSeats = $existingSeats->where('status_aktif', true)->values();
        $activeCount = $activeSeats->count();

        if ($activeCount === $targetCount) {
            return;
        }

        if ($activeCount > $targetCount) {
            $toDisable = $activeSeats->slice($targetCount);
            foreach ($toDisable as $seat) {
                $seat->update(['status_aktif' => false]);
            }

            return;
        }

        $needed = $targetCount - $activeCount;

        // Aktifkan kembali kursi nonaktif terlebih dahulu
        foreach ($existingSeats->where('status_aktif', false) as $inactiveSeat) {
            if ($needed <= 0) {
                break;
            }
            $inactiveSeat->update(['status_aktif' => true]);
            $needed--;
        }

        if ($needed <= 0) {
            return;
        }

        $usedCodes = $existingSeats->pluck('kode_kursi')->flip()->all();
        $index = 0;

        while ($needed > 0) {
            $zoneIdx = intdiv($index, 6);
            $seatNum = ($index % 6) + 1;
            $letter = chr(65 + ($zoneIdx % 26));
            $suffix = $zoneIdx >= 26 ? (string) intdiv($zoneIdx, 26) : '';
            $code = $letter.$suffix.$seatNum;
            $zoneName = 'MEJA ZONA '.$letter.$suffix;
            $index++;

            if (isset($usedCodes[$code])) {
                continue;
            }

            KursiRuangan::query()->create([
                'id_ruangan' => $ruangan->id_ruangan,
                'kode_kursi' => $code,
                'zona_meja' => $zoneName,
                'status_aktif' => true,
            ]);

            $usedCodes[$code] = true;
            $needed--;
        }
    }

    /**
     * @param  array<int, array{id_menu:int|string, jumlah_bonus:int|string}>  $bonuses
     */
    private function syncBonuses(Ruangan $ruangan, array $bonuses): void
    {
        $normalized = [];
        foreach ($bonuses as $row) {
            $menuId = (int) ($row['id_menu'] ?? 0);
            $qty = (int) ($row['jumlah_bonus'] ?? 0);
            if ($menuId > 0 && $qty > 0) {
                $normalized[$menuId] = ($normalized[$menuId] ?? 0) + $qty;
            }
        }

        // Nonaktifkan bonus lama yang tidak lagi dipilih
        $keepIds = array_keys($normalized);
        MenuBonusRuangan::query()
            ->where('id_ruangan', $ruangan->id_ruangan)
            ->when(! empty($keepIds), fn ($q) => $q->whereNotIn('id_menu', $keepIds))
            ->update(['status_aktif' => false]);

        foreach ($normalized as $menuId => $qty) {
            MenuBonusRuangan::query()->updateOrCreate(
                [
                    'id_ruangan' => $ruangan->id_ruangan,
                    'id_menu' => $menuId,
                ],
                [
                    'jumlah_bonus' => $qty,
                    'status_aktif' => true,
                ]
            );
        }
    }

    /**
     * @param  array<int, string>  $fields
     */
    private function normalizePriceFields(Request $request, array $fields): void
    {
        $normalized = [];
        foreach ($fields as $field) {
            if (! $request->has($field)) {
                continue;
            }
            $raw = $request->input($field);
            if ($raw === null || trim((string) $raw) === '') {
                $normalized[$field] = null;

                continue;
            }
            $digits = preg_replace('/[^\d-]+/', '', (string) $raw);
            $normalized[$field] = $digits === '' ? null : $digits;
        }

        if (! empty($normalized)) {
            $request->merge($normalized);
        }
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'ruangan';
        $slug = $base;
        $counter = 2;

        while (Ruangan::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function resolveImageUrl(?string $path, string $fallback): string
    {
        $target = filled($path) ? $path : $fallback;

        if (Str::startsWith($target, ['http://', 'https://', '/'])) {
            return $target;
        }

        return asset($target);
    }
}
