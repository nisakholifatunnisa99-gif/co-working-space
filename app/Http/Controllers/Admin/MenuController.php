<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPaketMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use App\Models\PermintaanPersetujuan;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): View
    {
        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->withCount([
                'menu' => fn ($q) => $q->whereNull('dihapus_pada'),
                'paketMenu' => fn ($q) => $q->whereNull('dihapus_pada'),
            ])
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $pendingMenuApprovals = PermintaanPersetujuan::query()
            ->where('tabel_target', 'menu')
            ->where('status_persetujuan', 'menunggu')
            ->orderByDesc('id_persetujuan')
            ->get()
            ->groupBy('id_target');

        $pendingPaketApprovals = PermintaanPersetujuan::query()
            ->where('tabel_target', 'paket_menu')
            ->where('status_persetujuan', 'menunggu')
            ->orderByDesc('id_persetujuan')
            ->get()
            ->groupBy('id_target');

        $menus = Menu::query()
            ->with('kategori')
            ->orderByDesc('id_menu')
            ->get()
            ->map(function (Menu $menu) use ($pendingMenuApprovals): array {
                $pendingAction = $pendingMenuApprovals->get($menu->id_menu, collect())->first()?->jenis_aksi;
                $statusLabel = match ($pendingAction) {
                    'hapus_menu' => 'Menunggu Hapus Owner',
                    'ubah_menu', 'ubah_harga_menu' => 'Menunggu Edit Owner',
                    'menu_baru' => 'Menunggu Owner',
                    default => $menu->status_persetujuan === 'menunggu'
                        ? 'Menunggu Owner'
                        : ($menu->status_persetujuan === 'ditolak'
                            ? 'Ditolak'
                            : ($menu->status_tersedia ? 'Tersedia' : 'Habis')),
                };

                return [
                    'id' => $menu->id_menu,
                    'name' => $menu->nama_menu,
                    'category' => $menu->kategori?->nama_kategori ?? 'Tanpa Kategori',
                    'price' => (int) ($menu->harga_promo ?? $menu->harga),
                    'original_price' => (int) $menu->harga,
                    'promo_price' => $menu->harga_promo !== null ? (int) $menu->harga_promo : null,
                    'status' => $statusLabel,
                    'status_persetujuan' => $pendingAction !== null ? 'menunggu' : (string) $menu->status_persetujuan,
                    'items_summary' => null,
                    'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                    'edit_url' => route('admin.menus.edit', $menu),
                    'delete_url' => route('admin.menus.destroy', $menu),
                ];
            })
            ->values()
            ->all();

        $packages = PaketMenu::query()
            ->with(['kategori', 'detailPaket.menu'])
            ->orderByDesc('id_paket_menu')
            ->get()
            ->map(function (PaketMenu $paket) use ($pendingPaketApprovals): array {
                $summary = $paket->detailPaket
                    ->filter(fn ($d) => $d->menu !== null)
                    ->map(fn ($d): string => "{$d->jumlah}x {$d->menu->nama_menu}")
                    ->implode(' + ');

                $pendingAction = $pendingPaketApprovals->get($paket->id_paket_menu, collect())->first()?->jenis_aksi;
                $statusLabel = match ($pendingAction) {
                    'hapus_paket_menu' => 'Menunggu Hapus Owner',
                    'ubah_paket_menu', 'ubah_harga_paket' => 'Menunggu Edit Owner',
                    'paket_menu_baru' => 'Menunggu Owner',
                    default => $paket->status_persetujuan === 'menunggu'
                        ? 'Menunggu Owner'
                        : ($paket->status_persetujuan === 'ditolak'
                            ? 'Ditolak'
                            : ($paket->status_tersedia ? 'Tersedia' : 'Habis')),
                };

                return [
                    'id' => $paket->id_paket_menu,
                    'name' => $paket->nama_paket,
                    'category' => $paket->kategori?->nama_kategori ?? 'Paket',
                    'price' => (int) ($paket->harga_promo ?? $paket->harga),
                    'original_price' => (int) $paket->harga,
                    'promo_price' => $paket->harga_promo !== null ? (int) $paket->harga_promo : null,
                    'status' => $statusLabel,
                    'status_persetujuan' => $pendingAction !== null ? 'menunggu' : (string) $paket->status_persetujuan,
                    'items_summary' => $summary !== '' ? $summary : null,
                    'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
                    'edit_url' => route('admin.packages.edit', $paket),
                    'delete_url' => route('admin.packages.destroy', $paket),
                ];
            })
            ->values()
            ->all();

        $categoryItems = $categories->map(function (KategoriMenu $kategori): array {
            $menuCount = (int) $kategori->menu_count;
            $paketCount = (int) $kategori->paket_menu_count;

            $countLabel = match (true) {
                $menuCount > 0 && $paketCount > 0 => "{$menuCount} Menu · {$paketCount} Paket",
                $paketCount > 0 => "{$paketCount} Paket",
                default => "{$menuCount} Menu",
            };

            return [
                'id' => $kategori->id_kategori,
                'name' => $kategori->nama_kategori,
                'count_label' => $countLabel,
                'update_url' => route('admin.categories.update', $kategori),
                'delete_url' => route('admin.categories.destroy', $kategori),
            ];
        })->values()->all();

        return view('admin.menus', [
            'menus' => $menus,
            'packages' => $packages,
            'categoryNames' => $categories->pluck('nama_kategori')->values()->all(),
            'categoryItems' => $categoryItems,
            'activeTab' => $request->routeIs('admin.categories.index') || $request->query('tab') === 'categories'
                ? 'categories'
                : ($request->query('tab') === 'packages' ? 'packages' : 'menus'),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->query('type') === 'paket' ? 'paket' : 'menu';

        return view('admin.menus-form', $this->formData(
            formType: $type,
            menu: null,
            paket: null,
        ));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
        ], [
            'nama_kategori.required' => 'Nama kategori menu wajib diisi.',
        ]);

        $nama = trim($validated['nama_kategori']);
        $exists = KategoriMenu::query()
            ->whereRaw('LOWER(nama_kategori) = ?', [Str::lower($nama)])
            ->exists();

        if ($exists) {
            return redirect()
                ->route('admin.categories.index')
                ->withInput()
                ->with('warning', "Kategori \"{$nama}\" sudah ada di database.");
        }

        $nextOrder = ((int) KategoriMenu::query()->max('urutan')) + 1;
        $kategori = KategoriMenu::query()->create([
            'nama_kategori' => $nama,
            'slug' => $this->generateUniqueSlug(KategoriMenu::class, $nama, 'kategori'),
            'urutan' => $nextOrder,
            'status_aktif' => true,
        ]);

        $this->auditLog->record(
            aksi: 'tambah_kategori_menu',
            modul: 'menu',
            pelaku: $request->user(),
            tabelTarget: 'kategori_menu',
            idTarget: $kategori->id_kategori,
            nilaiBaru: $kategori->only(['nama_kategori', 'slug', 'urutan']),
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori menu \"{$kategori->nama_kategori}\" berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, KategoriMenu $kategoriMenu): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
        ], [
            'nama_kategori.required' => 'Nama kategori menu wajib diisi.',
        ]);

        $nama = trim($validated['nama_kategori']);
        $exists = KategoriMenu::query()
            ->whereRaw('LOWER(nama_kategori) = ?', [Str::lower($nama)])
            ->where('id_kategori', '!=', $kategoriMenu->id_kategori)
            ->exists();

        if ($exists) {
            return redirect()
                ->back()
                ->withInput()
                ->with('warning', "Kategori \"{$nama}\" sudah ada di database.");
        }

        $oldValues = $kategoriMenu->only(['nama_kategori', 'slug', 'urutan']);
        $kategoriMenu->update(['nama_kategori' => $nama]);

        $this->auditLog->record(
            aksi: 'ubah_kategori_menu',
            modul: 'menu',
            pelaku: $request->user(),
            tabelTarget: 'kategori_menu',
            idTarget: $kategoriMenu->id_kategori,
            nilaiLama: $oldValues,
            nilaiBaru: $kategoriMenu->only(['nama_kategori', 'slug', 'urutan']),
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$kategoriMenu->nama_kategori}\" berhasil diperbarui.");
    }

    public function destroyCategory(Request $request, KategoriMenu $kategoriMenu): RedirectResponse
    {
        $menuCount = $kategoriMenu->menu()->whereNull('dihapus_pada')->count();
        $paketCount = $kategoriMenu->paketMenu()->whereNull('dihapus_pada')->count();

        if ($menuCount > 0 || $paketCount > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with('warning', "Kategori \"{$kategoriMenu->nama_kategori}\" masih digunakan oleh {$menuCount} menu dan {$paketCount} paket, sehingga tidak dapat dihapus.");
        }

        $snapshot = $kategoriMenu->only(['nama_kategori', 'slug', 'urutan', 'status_aktif']);
        $kategoriMenu->delete();

        $this->auditLog->record(
            aksi: 'hapus_kategori_menu',
            modul: 'menu',
            pelaku: $request->user(),
            tabelTarget: 'kategori_menu',
            idTarget: $kategoriMenu->id_kategori,
            nilaiLama: $snapshot,
        );

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$kategoriMenu->nama_kategori}\" berhasil dihapus.");
    }

    public function storeMenu(Request $request): RedirectResponse
    {
        $validated = $this->validateMenu($request);
        $admin = $request->user();

        $photoPath = null;
        if ($request->hasFile('foto_menu')) {
            $stored = $request->file('foto_menu')->store('menu', 'public');
            $photoPath = '/storage/'.$stored;
        }

        $menu = DB::transaction(function () use ($validated, $admin, $photoPath): Menu {
            $menu = Menu::query()->create([
                'id_kategori' => (int) $validated['id_kategori'],
                'nama_menu' => $validated['nama_menu'],
                'slug' => $this->generateUniqueSlug(Menu::class, $validated['nama_menu'], 'menu'),
                'deskripsi' => $validated['deskripsi'] ?? null,
                'foto_menu' => $photoPath,
                'harga' => (int) $validated['harga'],
                'harga_promo' => isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
                // Sesuai CHECK constraint chk_menu_tersedia_disetujui: menu baru menunggu persetujuan Owner
                'status_tersedia' => false,
                'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                'status_persetujuan' => 'menunggu',
                'id_pengaju' => $admin->id_pengguna,
                'versi' => 1,
            ]);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'menu_baru',
                'tabel_target' => 'menu',
                'id_target' => $menu->id_menu,
                'data_usulan' => [
                    'nama_menu' => $menu->nama_menu,
                    'id_kategori' => $menu->id_kategori,
                    'harga' => $menu->harga,
                    'harga_promo' => $menu->harga_promo,
                    'deskripsi' => $menu->deskripsi,
                    'status_tersedia' => array_key_exists('status_tersedia', $validated) ? (bool) $validated['status_tersedia'] : true,
                ],
                'versi_data' => 1,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => filled($validated['alasan_pengajuan'] ?? null)
                    ? $validated['alasan_pengajuan']
                    : "Pengajuan penambahan menu baru {$menu->nama_menu}",
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'tambah_menu',
                modul: 'menu',
                pelaku: $admin,
                tabelTarget: 'menu',
                idTarget: $menu->id_menu,
                nilaiBaru: $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_persetujuan']),
            );

            return $menu;
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Menu \"{$menu->nama_menu}\" berhasil ditambahkan dengan status Menunggu Persetujuan Owner.");
    }

    public function editMenu(Menu $menu): View
    {
        return view('admin.menus-form', $this->formData(
            formType: 'menu',
            menu: $menu,
            paket: null,
        ));
    }

    public function updateMenu(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $this->validateMenu($request);
        $admin = $request->user();

        $oldPhoto = $menu->foto_menu;
        $uploadedPhotoPath = null;
        if ($request->hasFile('foto_menu')) {
            $stored = $request->file('foto_menu')->store('menu', 'public');
            $uploadedPhotoPath = '/storage/'.$stored;
        }

        $hargaPromo = isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null;

        // Jika menu masih baru & belum disetujui Owner, perbarui draf + usulan menu_baru
        if ($menu->status_persetujuan === 'menunggu') {
            $newPhotoPath = $uploadedPhotoPath ?? $oldPhoto;

            DB::transaction(function () use ($validated, $menu, $admin, $newPhotoPath, $hargaPromo): void {
                $oldValues = $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia', 'versi']);

                $menu->update([
                    'id_kategori' => (int) $validated['id_kategori'],
                    'nama_menu' => $validated['nama_menu'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'foto_menu' => $newPhotoPath,
                    'harga' => (int) $validated['harga'],
                    'harga_promo' => $hargaPromo,
                    'status_tersedia' => false,
                    'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                    'versi' => (int) $menu->versi + 1,
                ]);

                PermintaanPersetujuan::query()
                    ->where('tabel_target', 'menu')
                    ->where('id_target', $menu->id_menu)
                    ->where('status_persetujuan', 'menunggu')
                    ->update([
                        'data_usulan' => [
                            'nama_menu' => $menu->nama_menu,
                            'id_kategori' => $menu->id_kategori,
                            'harga' => $menu->harga,
                            'harga_promo' => $menu->harga_promo,
                            'deskripsi' => $menu->deskripsi,
                        ],
                        'versi_data' => $menu->versi,
                    ]);

                $this->auditLog->record(
                    aksi: 'ubah_draf_menu',
                    modul: 'menu',
                    pelaku: $admin,
                    tabelTarget: 'menu',
                    idTarget: $menu->id_menu,
                    nilaiLama: $oldValues,
                    nilaiBaru: $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'versi']),
                );
            });

            if ($uploadedPhotoPath !== null && filled($oldPhoto) && Str::startsWith($oldPhoto, '/storage/')) {
                Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
            }

            return redirect()
                ->route('admin.menus', ['tab' => 'menus'])
                ->with('success', "Perubahan menu \"{$menu->nama_menu}\" telah disimpan dan menunggu persetujuan Owner.");
        }

        // Menu yang sudah ada: perubahan dikirim untuk persetujuan Owner terlebih dahulu
        $proposalData = [
            'id_kategori' => (int) $validated['id_kategori'],
            'nama_menu' => $validated['nama_menu'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'harga' => (int) $validated['harga'],
            'harga_promo' => $hargaPromo,
            'status_tersedia' => (bool) ($validated['status_tersedia'] ?? $menu->status_tersedia),
            'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? $menu->tampil_beranda),
        ];
        if ($uploadedPhotoPath !== null) {
            $proposalData['foto_menu'] = $uploadedPhotoPath;
        }

        $reason = filled($validated['alasan_pengajuan'] ?? null)
            ? (string) $validated['alasan_pengajuan']
            : "Pengajuan perubahan data menu {$menu->nama_menu}";

        DB::transaction(function () use ($menu, $admin, $proposalData, $reason): void {
            $existingPending = PermintaanPersetujuan::query()
                ->where('tabel_target', 'menu')
                ->where('id_target', $menu->id_menu)
                ->where('jenis_aksi', 'ubah_menu')
                ->where('status_persetujuan', 'menunggu')
                ->lockForUpdate()
                ->first();

            if ($existingPending !== null) {
                $existingPending->update([
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $menu->versi,
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            } else {
                PermintaanPersetujuan::query()->create([
                    'jenis_aksi' => 'ubah_menu',
                    'tabel_target' => 'menu',
                    'id_target' => $menu->id_menu,
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $menu->versi,
                    'status_persetujuan' => 'menunggu',
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            }

            $this->auditLog->record(
                aksi: 'ajukan_ubah_menu',
                modul: 'menu',
                pelaku: $admin,
                tabelTarget: 'menu',
                idTarget: $menu->id_menu,
                nilaiLama: $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia']),
                nilaiBaru: $proposalData,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Perubahan menu \"{$menu->nama_menu}\" telah diajukan dan menunggu persetujuan Owner.");
    }

    public function destroyMenu(Request $request, Menu $menu): RedirectResponse
    {
        $nama = $menu->nama_menu;
        $admin = $request->user();

        $alreadyPending = PermintaanPersetujuan::query()
            ->where('tabel_target', 'menu')
            ->where('id_target', $menu->id_menu)
            ->where('jenis_aksi', 'hapus_menu')
            ->where('status_persetujuan', 'menunggu')
            ->exists();

        if ($alreadyPending) {
            return redirect()
                ->route('admin.menus', ['tab' => 'menus'])
                ->with('warning', "Pengajuan penghapusan menu \"{$nama}\" sudah dikirim dan sedang menunggu persetujuan Owner.");
        }

        $reason = filled($request->input('alasan_pengajuan'))
            ? Str::limit(trim((string) $request->input('alasan_pengajuan')), 255, '')
            : "Pengajuan penghapusan menu {$nama}";

        DB::transaction(function () use ($menu, $admin, $reason): void {
            $snapshot = $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia']);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'hapus_menu',
                'tabel_target' => 'menu',
                'id_target' => $menu->id_menu,
                'data_usulan' => $snapshot,
                'versi_data' => (int) $menu->versi,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => $reason,
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'ajukan_hapus_menu',
                modul: 'menu',
                pelaku: $admin,
                tabelTarget: 'menu',
                idTarget: $menu->id_menu,
                nilaiLama: $snapshot,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Pengajuan penghapusan menu \"{$nama}\" telah dikirim dan menunggu persetujuan Owner.");
    }

    public function storePackage(Request $request): RedirectResponse
    {
        $validated = $this->validatePackage($request);
        $admin = $request->user();

        $photoPath = null;
        if ($request->hasFile('foto_paket')) {
            $stored = $request->file('foto_paket')->store('paket', 'public');
            $photoPath = '/storage/'.$stored;
        }

        $paket = DB::transaction(function () use ($validated, $admin, $photoPath): PaketMenu {
            $paket = PaketMenu::query()->create([
                'id_kategori' => (int) $validated['id_kategori'],
                'nama_paket' => $validated['nama_paket'],
                'slug' => $this->generateUniqueSlug(PaketMenu::class, $validated['nama_paket'], 'paket'),
                'deskripsi' => $validated['deskripsi'] ?? null,
                'foto_paket' => $photoPath,
                'harga' => (int) $validated['harga'],
                'harga_promo' => isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
                // Sesuai CHECK constraint chk_paket_menu_tersedia_disetujui: paket baru menunggu persetujuan Owner
                'status_tersedia' => false,
                'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                'status_persetujuan' => 'menunggu',
                'id_pengaju' => $admin->id_pengguna,
                'versi' => 1,
            ]);

            $normalizedItems = $this->syncPackageItems($paket, $validated['items']);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'paket_menu_baru',
                'tabel_target' => 'paket_menu',
                'id_target' => $paket->id_paket_menu,
                'data_usulan' => [
                    'nama_paket' => $paket->nama_paket,
                    'id_kategori' => $paket->id_kategori,
                    'harga' => $paket->harga,
                    'harga_promo' => $paket->harga_promo,
                    'deskripsi' => $paket->deskripsi,
                    'status_tersedia' => array_key_exists('status_tersedia', $validated) ? (bool) $validated['status_tersedia'] : true,
                    'items' => $normalizedItems,
                ],
                'versi_data' => 1,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => filled($validated['alasan_pengajuan'] ?? null)
                    ? $validated['alasan_pengajuan']
                    : "Pengajuan penambahan paket menu baru {$paket->nama_paket}",
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'tambah_paket_menu',
                modul: 'paket_menu',
                pelaku: $admin,
                tabelTarget: 'paket_menu',
                idTarget: $paket->id_paket_menu,
                nilaiBaru: [
                    'nama_paket' => $paket->nama_paket,
                    'harga' => $paket->harga,
                    'items' => $normalizedItems,
                    'status_persetujuan' => $paket->status_persetujuan,
                ],
            );

            return $paket;
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Paket \"{$paket->nama_paket}\" berhasil ditambahkan dengan status Menunggu Persetujuan Owner.");
    }

    public function editPackage(PaketMenu $paketMenu): View
    {
        $paketMenu->load('detailPaket.menu');

        return view('admin.menus-form', $this->formData(
            formType: 'paket',
            menu: null,
            paket: $paketMenu,
        ));
    }

    public function updatePackage(Request $request, PaketMenu $paketMenu): RedirectResponse
    {
        $validated = $this->validatePackage($request);
        $admin = $request->user();

        $oldPhoto = $paketMenu->foto_paket;
        $uploadedPhotoPath = null;
        if ($request->hasFile('foto_paket')) {
            $stored = $request->file('foto_paket')->store('paket', 'public');
            $uploadedPhotoPath = '/storage/'.$stored;
        }

        $hargaPromo = isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null;
        $normalizedItems = collect($validated['items'] ?? [])
            ->filter(fn ($row) => is_array($row) && (int) ($row['id_menu'] ?? 0) > 0 && (int) ($row['jumlah'] ?? 0) > 0)
            ->map(fn ($row) => ['id_menu' => (int) $row['id_menu'], 'jumlah' => (int) $row['jumlah']])
            ->values()
            ->all();

        if ($paketMenu->status_persetujuan === 'menunggu') {
            $newPhotoPath = $uploadedPhotoPath ?? $oldPhoto;

            DB::transaction(function () use ($validated, $paketMenu, $admin, $newPhotoPath, $hargaPromo): void {
                $oldValues = $paketMenu->only(['nama_paket', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia', 'versi']);

                $paketMenu->update([
                    'id_kategori' => (int) $validated['id_kategori'],
                    'nama_paket' => $validated['nama_paket'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'foto_paket' => $newPhotoPath,
                    'harga' => (int) $validated['harga'],
                    'harga_promo' => $hargaPromo,
                    'status_tersedia' => false,
                    'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                    'versi' => (int) $paketMenu->versi + 1,
                ]);

                $syncedItems = $this->syncPackageItems($paketMenu, $validated['items']);

                PermintaanPersetujuan::query()
                    ->where('tabel_target', 'paket_menu')
                    ->where('id_target', $paketMenu->id_paket_menu)
                    ->where('status_persetujuan', 'menunggu')
                    ->update([
                        'data_usulan' => [
                            'nama_paket' => $paketMenu->nama_paket,
                            'id_kategori' => $paketMenu->id_kategori,
                            'harga' => $paketMenu->harga,
                            'harga_promo' => $paketMenu->harga_promo,
                            'deskripsi' => $paketMenu->deskripsi,
                            'items' => $syncedItems,
                        ],
                        'versi_data' => $paketMenu->versi,
                    ]);

                $this->auditLog->record(
                    aksi: 'ubah_draf_paket_menu',
                    modul: 'paket_menu',
                    pelaku: $admin,
                    tabelTarget: 'paket_menu',
                    idTarget: $paketMenu->id_paket_menu,
                    nilaiLama: $oldValues,
                    nilaiBaru: ['nama_paket' => $paketMenu->nama_paket, 'harga' => $paketMenu->harga, 'items' => $syncedItems],
                );
            });

            if ($uploadedPhotoPath !== null && filled($oldPhoto) && Str::startsWith($oldPhoto, '/storage/')) {
                Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
            }

            return redirect()
                ->route('admin.menus', ['tab' => 'packages'])
                ->with('success', "Perubahan paket \"{$paketMenu->nama_paket}\" telah disimpan dan menunggu persetujuan Owner.");
        }

        $proposalData = [
            'id_kategori' => (int) $validated['id_kategori'],
            'nama_paket' => $validated['nama_paket'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'harga' => (int) $validated['harga'],
            'harga_promo' => $hargaPromo,
            'status_tersedia' => (bool) ($validated['status_tersedia'] ?? $paketMenu->status_tersedia),
            'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? $paketMenu->tampil_beranda),
            'items' => $normalizedItems,
        ];
        if ($uploadedPhotoPath !== null) {
            $proposalData['foto_paket'] = $uploadedPhotoPath;
        }

        $reason = filled($validated['alasan_pengajuan'] ?? null)
            ? (string) $validated['alasan_pengajuan']
            : "Pengajuan perubahan data paket menu {$paketMenu->nama_paket}";

        DB::transaction(function () use ($paketMenu, $admin, $proposalData, $reason): void {
            $existingPending = PermintaanPersetujuan::query()
                ->where('tabel_target', 'paket_menu')
                ->where('id_target', $paketMenu->id_paket_menu)
                ->where('jenis_aksi', 'ubah_paket_menu')
                ->where('status_persetujuan', 'menunggu')
                ->lockForUpdate()
                ->first();

            if ($existingPending !== null) {
                $existingPending->update([
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $paketMenu->versi,
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            } else {
                PermintaanPersetujuan::query()->create([
                    'jenis_aksi' => 'ubah_paket_menu',
                    'tabel_target' => 'paket_menu',
                    'id_target' => $paketMenu->id_paket_menu,
                    'data_usulan' => $proposalData,
                    'versi_data' => (int) $paketMenu->versi,
                    'status_persetujuan' => 'menunggu',
                    'alasan_pengajuan' => $reason,
                    'id_pengaju' => $admin->id_pengguna,
                ]);
            }

            $this->auditLog->record(
                aksi: 'ajukan_ubah_paket_menu',
                modul: 'paket_menu',
                pelaku: $admin,
                tabelTarget: 'paket_menu',
                idTarget: $paketMenu->id_paket_menu,
                nilaiLama: $paketMenu->only(['nama_paket', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia']),
                nilaiBaru: $proposalData,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Perubahan paket \"{$paketMenu->nama_paket}\" telah diajukan dan menunggu persetujuan Owner.");
    }

    public function destroyPackage(Request $request, PaketMenu $paketMenu): RedirectResponse
    {
        $nama = $paketMenu->nama_paket;
        $admin = $request->user();

        $alreadyPending = PermintaanPersetujuan::query()
            ->where('tabel_target', 'paket_menu')
            ->where('id_target', $paketMenu->id_paket_menu)
            ->where('jenis_aksi', 'hapus_paket_menu')
            ->where('status_persetujuan', 'menunggu')
            ->exists();

        if ($alreadyPending) {
            return redirect()
                ->route('admin.menus', ['tab' => 'packages'])
                ->with('warning', "Pengajuan penghapusan paket \"{$nama}\" sudah dikirim dan sedang menunggu persetujuan Owner.");
        }

        $reason = filled($request->input('alasan_pengajuan'))
            ? Str::limit(trim((string) $request->input('alasan_pengajuan')), 255, '')
            : "Pengajuan penghapusan paket menu {$nama}";

        DB::transaction(function () use ($paketMenu, $admin, $reason): void {
            $snapshot = $paketMenu->only(['nama_paket', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia']);

            PermintaanPersetujuan::query()->create([
                'jenis_aksi' => 'hapus_paket_menu',
                'tabel_target' => 'paket_menu',
                'id_target' => $paketMenu->id_paket_menu,
                'data_usulan' => $snapshot,
                'versi_data' => (int) $paketMenu->versi,
                'status_persetujuan' => 'menunggu',
                'alasan_pengajuan' => $reason,
                'id_pengaju' => $admin->id_pengguna,
            ]);

            $this->auditLog->record(
                aksi: 'ajukan_hapus_paket_menu',
                modul: 'paket_menu',
                pelaku: $admin,
                tabelTarget: 'paket_menu',
                idTarget: $paketMenu->id_paket_menu,
                nilaiLama: $snapshot,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Pengajuan penghapusan paket \"{$nama}\" telah dikirim dan menunggu persetujuan Owner.");
    }

    private function validateMenu(Request $request): array
    {
        $this->normalizePriceFields($request, ['harga', 'harga_promo']);

        return $request->validate([
            'nama_menu' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'harga' => ['required', 'integer', 'min:0'],
            'harga_promo' => ['nullable', 'integer', 'min:0', 'lte:harga'],
            'foto_menu' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status_tersedia' => ['nullable', 'boolean'],
            'tampil_beranda' => ['nullable', 'boolean'],
            'alasan_pengajuan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'id_kategori.required' => 'Kategori menu wajib dipilih.',
            'harga.required' => 'Harga menu wajib diisi.',
            'harga_promo.lte' => 'Harga promo tidak boleh lebih besar dari harga normal.',
            'foto_menu.image' => 'Foto menu harus berupa file gambar (JPG, PNG, atau WEBP).',
        ]);
    }

    private function validatePackage(Request $request): array
    {
        $this->normalizePriceFields($request, ['harga', 'harga_promo']);

        return $request->validate([
            'nama_paket' => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'harga' => ['required', 'integer', 'min:0'],
            'harga_promo' => ['nullable', 'integer', 'min:0', 'lte:harga'],
            'foto_paket' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'status_tersedia' => ['nullable', 'boolean'],
            'tampil_beranda' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menu,id_menu'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:50'],
            'alasan_pengajuan' => ['nullable', 'string', 'max:255'],
        ], [
            'nama_paket.required' => 'Nama paket wajib diisi.',
            'id_kategori.required' => 'Kategori paket wajib dipilih.',
            'harga.required' => 'Harga paket wajib diisi.',
            'harga_promo.lte' => 'Harga promo paket tidak boleh lebih besar dari harga normal.',
            'items.required' => 'Pilih minimal 1 item menu untuk isi paket.',
            'items.min' => 'Pilih minimal 1 item menu untuk isi paket.',
            'foto_paket.image' => 'Foto paket harus berupa file gambar (JPG, PNG, atau WEBP).',
        ]);
    }

    private function formData(string $formType, ?Menu $menu, ?PaketMenu $paket): array
    {
        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get(['id_kategori', 'nama_kategori', 'slug']);

        $allMenus = Menu::query()
            ->with('kategori:id_kategori,nama_kategori')
            ->orderBy('nama_menu')
            ->get(['id_menu', 'id_kategori', 'nama_menu', 'harga', 'harga_promo']);

        $defaultPaketCategoryId = $categories->firstWhere('slug', 'paket')?->id_kategori
            ?? $categories->first()?->id_kategori;

        $initialPackageItems = [];
        if (old('items') !== null) {
            $initialPackageItems = collect((array) old('items'))
                ->map(function (array $row) use ($allMenus): array {
                    $idMenu = (int) ($row['id_menu'] ?? 0);
                    $m = $allMenus->firstWhere('id_menu', $idMenu);

                    return [
                        'id_menu' => $idMenu,
                        'name' => $m?->nama_menu ?? 'Menu #'.$idMenu,
                        'category' => $m?->kategori?->nama_kategori ?? 'Menu',
                        'qty' => max(1, (int) ($row['jumlah'] ?? 1)),
                    ];
                })
                ->filter(fn (array $row) => $row['id_menu'] > 0)
                ->values()
                ->all();
        } elseif ($paket !== null) {
            $initialPackageItems = $paket->detailPaket
                ->filter(fn ($d) => $d->menu !== null)
                ->map(fn ($d): array => [
                    'id_menu' => (int) $d->id_menu,
                    'name' => $d->menu->nama_menu,
                    'category' => $d->menu->kategori?->nama_kategori ?? 'Menu',
                    'qty' => max(1, (int) $d->jumlah),
                ])
                ->values()
                ->all();
        }

        $photoPreviewUrl = '';
        if ($menu !== null && filled($menu->foto_menu)) {
            $photoPreviewUrl = $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg');
        } elseif ($paket !== null && filled($paket->foto_paket)) {
            $photoPreviewUrl = $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg');
        }

        return [
            'formType' => $formType,
            'isEdit' => $menu !== null || $paket !== null,
            'menu' => $menu,
            'paket' => $paket,
            'categories' => $categories,
            'allMenus' => $allMenus,
            'defaultPaketCategoryId' => $defaultPaketCategoryId,
            'initialPackageItems' => $initialPackageItems,
            'photoPreviewUrl' => $photoPreviewUrl,
        ];
    }

    /**
     * @param  array<int, array{id_menu:int|string, jumlah:int|string}>  $items
     * @return array<int, array{id_menu:int, jumlah:int}>
     */
    private function syncPackageItems(PaketMenu $paket, array $items): array
    {
        $grouped = [];
        foreach ($items as $row) {
            $menuId = (int) ($row['id_menu'] ?? 0);
            $qty = (int) ($row['jumlah'] ?? 0);
            if ($menuId > 0 && $qty > 0) {
                $grouped[$menuId] = ($grouped[$menuId] ?? 0) + $qty;
            }
        }

        DetailPaketMenu::query()
            ->where('id_paket_menu', $paket->id_paket_menu)
            ->delete();

        $normalized = [];
        foreach ($grouped as $menuId => $qty) {
            DetailPaketMenu::query()->create([
                'id_paket_menu' => $paket->id_paket_menu,
                'id_menu' => $menuId,
                'jumlah' => $qty,
            ]);
            $normalized[] = ['id_menu' => $menuId, 'jumlah' => $qty];
        }

        return $normalized;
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

    /**
     * @param  class-string<KategoriMenu|Menu|PaketMenu>  $modelClass
     */
    private function generateUniqueSlug(string $modelClass, string $name, string $fallback): string
    {
        $base = Str::slug($name) ?: $fallback;
        $slug = $base;
        $counter = 2;

        while ($modelClass::withTrashed()->where('slug', $slug)->exists()) {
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
