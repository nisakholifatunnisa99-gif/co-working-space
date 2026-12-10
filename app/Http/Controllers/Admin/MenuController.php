<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPaketMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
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
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $menus = Menu::query()
            ->with('kategori')
            ->orderByDesc('id_menu')
            ->get()
            ->map(fn (Menu $menu): array => [
                'id' => $menu->id_menu,
                'name' => $menu->nama_menu,
                'category' => $menu->kategori?->nama_kategori ?? 'Tanpa Kategori',
                'price' => (int) ($menu->harga_promo ?? $menu->harga),
                'original_price' => (int) $menu->harga,
                'promo_price' => $menu->harga_promo !== null ? (int) $menu->harga_promo : null,
                'status' => $menu->status_persetujuan === 'menunggu'
                    ? 'Menunggu Owner'
                    : ($menu->status_persetujuan === 'ditolak'
                        ? 'Ditolak'
                        : ($menu->status_tersedia ? 'Tersedia' : 'Habis')),
                'status_persetujuan' => (string) $menu->status_persetujuan,
                'items_summary' => null,
                'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
                'edit_url' => route('admin.menus.edit', $menu),
                'delete_url' => route('admin.menus.destroy', $menu),
            ])
            ->values()
            ->all();

        $packages = PaketMenu::query()
            ->with(['kategori', 'detailPaket.menu'])
            ->orderByDesc('id_paket_menu')
            ->get()
            ->map(function (PaketMenu $paket): array {
                $summary = $paket->detailPaket
                    ->filter(fn ($d) => $d->menu !== null)
                    ->map(fn ($d): string => "{$d->jumlah}x {$d->menu->nama_menu}")
                    ->implode(' + ');

                return [
                    'id' => $paket->id_paket_menu,
                    'name' => $paket->nama_paket,
                    'category' => $paket->kategori?->nama_kategori ?? 'Paket',
                    'price' => (int) ($paket->harga_promo ?? $paket->harga),
                    'original_price' => (int) $paket->harga,
                    'promo_price' => $paket->harga_promo !== null ? (int) $paket->harga_promo : null,
                    'status' => $paket->status_persetujuan === 'menunggu'
                        ? 'Menunggu Owner'
                        : ($paket->status_persetujuan === 'ditolak'
                            ? 'Ditolak'
                            : ($paket->status_tersedia ? 'Tersedia' : 'Habis')),
                    'status_persetujuan' => (string) $paket->status_persetujuan,
                    'items_summary' => $summary !== '' ? $summary : null,
                    'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
                    'edit_url' => route('admin.packages.edit', $paket),
                    'delete_url' => route('admin.packages.destroy', $paket),
                ];
            })
            ->values()
            ->all();

        return view('admin.menus', [
            'menus' => $menus,
            'packages' => $packages,
            'categoryNames' => $categories->pluck('nama_kategori')->values()->all(),
            'activeTab' => $request->query('tab') === 'packages' ? 'packages' : 'menus',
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
                ->route('admin.menus')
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
            ->route('admin.menus')
            ->with('success', "Kategori menu \"{$kategori->nama_kategori}\" berhasil ditambahkan.");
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
        $newPhotoPath = $oldPhoto;
        if ($request->hasFile('foto_menu')) {
            $stored = $request->file('foto_menu')->store('menu', 'public');
            $newPhotoPath = '/storage/'.$stored;
        }

        DB::transaction(function () use ($validated, $menu, $admin, $newPhotoPath): void {
            $oldValues = $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia', 'versi']);

            $requestedAvailable = (bool) ($validated['status_tersedia'] ?? false);
            $effectiveAvailable = $menu->status_persetujuan === 'disetujui' ? $requestedAvailable : false;

            $menu->update([
                'id_kategori' => (int) $validated['id_kategori'],
                'nama_menu' => $validated['nama_menu'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'foto_menu' => $newPhotoPath,
                'harga' => (int) $validated['harga'],
                'harga_promo' => isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
                'status_tersedia' => $effectiveAvailable,
                'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                'versi' => (int) $menu->versi + 1,
            ]);

            if ($menu->status_persetujuan === 'menunggu') {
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
            }

            $this->auditLog->record(
                aksi: 'ubah_menu',
                modul: 'menu',
                pelaku: $admin,
                tabelTarget: 'menu',
                idTarget: $menu->id_menu,
                nilaiLama: $oldValues,
                nilaiBaru: $menu->only(['nama_menu', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia', 'versi']),
            );
        });

        if ($request->hasFile('foto_menu') && filled($oldPhoto) && Str::startsWith($oldPhoto, '/storage/')) {
            Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
        }

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Menu \"{$menu->nama_menu}\" berhasil diperbarui.");
    }

    public function destroyMenu(Request $request, Menu $menu): RedirectResponse
    {
        $nama = $menu->nama_menu;
        $admin = $request->user();

        DB::transaction(function () use ($menu, $admin): void {
            $oldValues = $menu->only(['nama_menu', 'id_kategori', 'harga', 'status_tersedia']);
            MenuBonusRuangan::query()
                ->where('id_menu', $menu->id_menu)
                ->update(['status_aktif' => false]);
            $menu->forceFill(['status_tersedia' => false])->save();
            $menu->delete();

            $this->auditLog->record(
                aksi: 'hapus_menu',
                modul: 'menu',
                pelaku: $admin,
                tabelTarget: 'menu',
                idTarget: $menu->id_menu,
                nilaiLama: $oldValues,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Menu \"{$nama}\" berhasil dihapus.");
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
        $newPhotoPath = $oldPhoto;
        if ($request->hasFile('foto_paket')) {
            $stored = $request->file('foto_paket')->store('paket', 'public');
            $newPhotoPath = '/storage/'.$stored;
        }

        DB::transaction(function () use ($validated, $paketMenu, $admin, $newPhotoPath): void {
            $oldValues = $paketMenu->only(['nama_paket', 'id_kategori', 'harga', 'harga_promo', 'status_tersedia', 'versi']);

            $requestedAvailable = (bool) ($validated['status_tersedia'] ?? false);
            $effectiveAvailable = $paketMenu->status_persetujuan === 'disetujui' ? $requestedAvailable : false;

            $paketMenu->update([
                'id_kategori' => (int) $validated['id_kategori'],
                'nama_paket' => $validated['nama_paket'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'foto_paket' => $newPhotoPath,
                'harga' => (int) $validated['harga'],
                'harga_promo' => isset($validated['harga_promo']) && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
                'status_tersedia' => $effectiveAvailable,
                'tampil_beranda' => (bool) ($validated['tampil_beranda'] ?? false),
                'versi' => (int) $paketMenu->versi + 1,
            ]);

            $normalizedItems = $this->syncPackageItems($paketMenu, $validated['items']);

            if ($paketMenu->status_persetujuan === 'menunggu') {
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
                            'items' => $normalizedItems,
                        ],
                        'versi_data' => $paketMenu->versi,
                    ]);
            }

            $this->auditLog->record(
                aksi: 'ubah_paket_menu',
                modul: 'paket_menu',
                pelaku: $admin,
                tabelTarget: 'paket_menu',
                idTarget: $paketMenu->id_paket_menu,
                nilaiLama: $oldValues,
                nilaiBaru: [
                    'nama_paket' => $paketMenu->nama_paket,
                    'harga' => $paketMenu->harga,
                    'status_tersedia' => $paketMenu->status_tersedia,
                    'items' => $normalizedItems,
                    'versi' => $paketMenu->versi,
                ],
            );
        });

        if ($request->hasFile('foto_paket') && filled($oldPhoto) && Str::startsWith($oldPhoto, '/storage/')) {
            Storage::disk('public')->delete(Str::after($oldPhoto, '/storage/'));
        }

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Paket \"{$paketMenu->nama_paket}\" berhasil diperbarui.");
    }

    public function destroyPackage(Request $request, PaketMenu $paketMenu): RedirectResponse
    {
        $nama = $paketMenu->nama_paket;
        $admin = $request->user();

        DB::transaction(function () use ($paketMenu, $admin): void {
            $oldValues = $paketMenu->only(['nama_paket', 'id_kategori', 'harga', 'status_tersedia']);
            $paketMenu->forceFill(['status_tersedia' => false])->save();
            $paketMenu->delete();

            $this->auditLog->record(
                aksi: 'hapus_paket_menu',
                modul: 'paket_menu',
                pelaku: $admin,
                tabelTarget: 'paket_menu',
                idTarget: $paketMenu->id_paket_menu,
                nilaiLama: $oldValues,
            );
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Paket \"{$nama}\" berhasil dihapus.");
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
            ->orderBy('nama_menu')
            ->get(['id_menu', 'nama_menu', 'harga', 'harga_promo']);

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
