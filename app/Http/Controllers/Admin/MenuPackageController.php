<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPaketMenu;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuPackageController extends Controller
{
    public function index(Request $request): View
    {
        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->pluck('nama_kategori')
            ->values()
            ->all();

        $menus = Menu::query()
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $menu): array => [
                'id'                 => (int) $menu->id_menu,
                'name'               => (string) $menu->nama_menu,
                'category'           => (string) ($menu->kategori?->nama_kategori ?? 'Tanpa Kategori'),
                'price'              => (int) $menu->harga,
                'promo_price'        => $menu->harga_promo !== null ? (int) $menu->harga_promo : null,
                'status'             => $menu->status_tersedia ? 'Tersedia' : 'Habis',
                'status_persetujuan' => (string) $menu->status_persetujuan,
                'subtitle'           => Str::limit((string) ($menu->deskripsi ?? ''), 65),
                'image'              => $this->resolveImage($menu->foto_menu, 'images/latte.jpg'),
                'edit_url'           => route('admin.menus.edit', $menu->id_menu),
            ])
            ->values()
            ->all();

        $packages = PaketMenu::query()
            ->with(['kategori', 'detailPaket.menu'])
            ->orderBy('id_paket_menu')
            ->get()
            ->map(function (PaketMenu $paket): array {
                $itemsSummary = $paket->detailPaket
                    ->filter(fn (DetailPaketMenu $d) => $d->menu !== null)
                    ->map(fn (DetailPaketMenu $d): string => "{$d->jumlah}x {$d->menu->nama_menu}")
                    ->implode(', ');

                return [
                    'id'                 => (int) $paket->id_paket_menu,
                    'name'               => (string) $paket->nama_paket,
                    'category'           => (string) ($paket->kategori?->nama_kategori ?? 'Paket'),
                    'price'              => (int) $paket->harga,
                    'promo_price'        => $paket->harga_promo !== null ? (int) $paket->harga_promo : null,
                    'status'             => $paket->status_tersedia ? 'Tersedia' : 'Habis',
                    'status_persetujuan' => (string) $paket->status_persetujuan,
                    'subtitle'           => $itemsSummary !== '' ? 'Isi: ' . $itemsSummary : Str::limit((string) ($paket->deskripsi ?? ''), 65),
                    'image'              => $this->resolveImage($paket->foto_paket, 'images/sandwich.jpg'),
                    'edit_url'           => route('admin.packages.edit', $paket->id_paket_menu),
                ];
            })
            ->values()
            ->all();

        $activeTab = $request->query('tab') === 'packages' ? 'packages' : 'menus';

        return view('admin.menus', [
            'menus'      => $menus,
            'packages'   => $packages,
            'categories' => $categories,
            'activeTab'  => $activeTab,
        ]);
    }

    public function editMenu(Menu $menu): View
    {
        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.menus-edit', [
            'menu'          => $menu,
            'categories'    => $categories,
            'currentImage'  => $this->resolveImage($menu->foto_menu, 'images/latte.jpg'),
        ]);
    }

    public function updateMenu(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'nama_menu'       => ['required', 'string', 'max:150'],
            'id_kategori'     => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'deskripsi'       => ['nullable', 'string'],
            'harga'           => ['required', 'integer', 'min:0'],
            'harga_promo'     => ['nullable', 'integer', 'min:0', 'lte:harga'],
            'status_tersedia' => ['required', 'boolean'],
            'foto_menu'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'nama_menu.required'   => 'Nama menu wajib diisi.',
            'id_kategori.required' => 'Kategori menu wajib dipilih.',
            'harga.required'       => 'Harga menu wajib diisi.',
            'harga_promo.lte'      => 'Harga promo tidak boleh melebihi harga normal.',
            'foto_menu.image'      => 'File foto harus berupa gambar (JPG, PNG, atau WEBP).',
        ]);

        $statusTersedia = (bool) $validated['status_tersedia'];
        if ($statusTersedia && $menu->status_persetujuan !== 'disetujui') {
            return back()
                ->withInput()
                ->withErrors(['status_tersedia' => 'Menu belum disetujui Owner sehingga status belum dapat diubah menjadi Tersedia.']);
        }

        $fotoPath = $menu->foto_menu;
        if ($request->hasFile('foto_menu')) {
            $fotoPath = $this->storeUploadedImage($request->file('foto_menu'), 'menu');
        }

        $menu->update([
            'id_kategori'     => (int) $validated['id_kategori'],
            'nama_menu'       => trim($validated['nama_menu']),
            'deskripsi'       => $validated['deskripsi'] !== null ? trim((string) $validated['deskripsi']) : null,
            'foto_menu'       => $fotoPath,
            'harga'           => (int) $validated['harga'],
            'harga_promo'     => $validated['harga_promo'] !== null && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
            'status_tersedia' => $statusTersedia,
            'versi'           => ((int) $menu->versi) + 1,
        ]);

        return redirect()
            ->route('admin.menus', ['tab' => 'menus'])
            ->with('success', "Menu \"{$menu->nama_menu}\" berhasil diperbarui.");
    }

    public function editPackage(PaketMenu $paket): View
    {
        $paket->load('detailPaket.menu');

        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        $allMenus = Menu::query()
            ->with('kategori')
            ->orderBy('nama_menu')
            ->get()
            ->map(fn (Menu $m): array => [
                'id'       => (int) $m->id_menu,
                'name'     => (string) $m->nama_menu,
                'category' => (string) ($m->kategori?->nama_kategori ?? 'Menu'),
                'price'    => (int) $m->harga,
            ])
            ->values()
            ->all();

        $existingItems = $paket->detailPaket
            ->map(fn (DetailPaketMenu $d): array => [
                'id_menu' => (int) $d->id_menu,
                'jumlah'  => (int) $d->jumlah,
            ])
            ->values()
            ->all();

        return view('admin.packages-edit', [
            'paket'         => $paket,
            'categories'    => $categories,
            'allMenus'      => $allMenus,
            'existingItems' => $existingItems,
            'currentImage'  => $this->resolveImage($paket->foto_paket, 'images/sandwich.jpg'),
        ]);
    }

    public function updatePackage(Request $request, PaketMenu $paket): RedirectResponse
    {
        $validated = $request->validate([
            'nama_paket'      => ['required', 'string', 'max:150'],
            'id_kategori'     => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'deskripsi'       => ['nullable', 'string'],
            'harga'           => ['required', 'integer', 'min:0'],
            'harga_promo'     => ['nullable', 'integer', 'min:0', 'lte:harga'],
            'status_tersedia' => ['required', 'boolean'],
            'foto_paket'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'items'           => ['nullable', 'array'],
            'items.*.id_menu' => ['required_with:items', 'integer', 'exists:menu,id_menu'],
            'items.*.jumlah'  => ['required_with:items', 'integer', 'min:1', 'max:99'],
        ], [
            'nama_paket.required'  => 'Nama paket wajib diisi.',
            'id_kategori.required' => 'Kategori paket wajib dipilih.',
            'harga.required'       => 'Harga paket wajib diisi.',
            'harga_promo.lte'      => 'Harga promo tidak boleh melebihi harga normal.',
            'foto_paket.image'     => 'File foto harus berupa gambar (JPG, PNG, atau WEBP).',
        ]);

        $statusTersedia = (bool) $validated['status_tersedia'];
        if ($statusTersedia && $paket->status_persetujuan !== 'disetujui') {
            return back()
                ->withInput()
                ->withErrors(['status_tersedia' => 'Paket belum disetujui Owner sehingga status belum dapat diubah menjadi Tersedia.']);
        }

        $fotoPath = $paket->foto_paket;
        if ($request->hasFile('foto_paket')) {
            $fotoPath = $this->storeUploadedImage($request->file('foto_paket'), 'paket');
        }

        DB::transaction(function () use ($request, $paket, $validated, $fotoPath, $statusTersedia): void {
            $paket->update([
                'id_kategori'     => (int) $validated['id_kategori'],
                'nama_paket'      => trim($validated['nama_paket']),
                'deskripsi'       => $validated['deskripsi'] !== null ? trim((string) $validated['deskripsi']) : null,
                'foto_paket'      => $fotoPath,
                'harga'           => (int) $validated['harga'],
                'harga_promo'     => $validated['harga_promo'] !== null && $validated['harga_promo'] !== '' ? (int) $validated['harga_promo'] : null,
                'status_tersedia' => $statusTersedia,
                'versi'           => ((int) $paket->versi) + 1,
            ]);

            if ($request->boolean('items_submitted') || array_key_exists('items', $validated)) {
                $aggregated = [];
                foreach ($validated['items'] ?? [] as $row) {
                    $menuId = (int) ($row['id_menu'] ?? 0);
                    $qty = (int) ($row['jumlah'] ?? 0);
                    if ($menuId > 0 && $qty > 0) {
                        $aggregated[$menuId] = ($aggregated[$menuId] ?? 0) + $qty;
                    }
                }

                DetailPaketMenu::query()
                    ->where('id_paket_menu', $paket->id_paket_menu)
                    ->delete();

                foreach ($aggregated as $menuId => $qty) {
                    DetailPaketMenu::create([
                        'id_paket_menu' => $paket->id_paket_menu,
                        'id_menu'       => $menuId,
                        'jumlah'        => $qty,
                    ]);
                }
            }
        });

        return redirect()
            ->route('admin.menus', ['tab' => 'packages'])
            ->with('success', "Paket \"{$paket->nama_paket}\" berhasil diperbarui.");
    }

    private function storeUploadedImage($file, string $folder): string
    {
        $relativeDir = 'images/uploads/' . $folder;
        $targetDir = public_path($relativeDir);
        File::ensureDirectoryExists($targetDir);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = $folder . '-' . now()->format('YmdHis') . '-' . Str::random(6) . '.' . $ext;
        $file->move($targetDir, $filename);

        return $relativeDir . '/' . $filename;
    }

    private function resolveImage(?string $path, string $fallback): string
    {
        if (blank($path)) {
            return asset($fallback);
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        if (Str::startsWith($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
