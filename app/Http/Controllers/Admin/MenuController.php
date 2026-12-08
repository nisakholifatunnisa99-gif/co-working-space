<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $categories = KategoriMenu::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->pluck('nama_kategori')
            ->values()
            ->all();

        $menus = Menu::query()
            ->with('kategori')
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $m) => [
                'id'         => $m->id_menu,
                'name'       => $m->nama_menu,
                'category'   => $m->kategori?->nama_kategori ?? 'Umum',
                'price'      => $m->hargaAktif(),
                'status'     => $m->status_tersedia ? 'Tersedia' : 'Habis',
                'image'      => $m->fotoUrl(),
                'edit_url'   => route('admin.menus.edit', $m->id_menu),
                'delete_url' => route('admin.menus.destroy', $m->id_menu),
            ])
            ->values()
            ->all();

        $packages = PaketMenu::query()
            ->with('kategori')
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $p) => [
                'id'         => $p->id_paket_menu,
                'name'       => $p->nama_paket,
                'category'   => $p->kategori?->nama_kategori ?? 'Paket',
                'price'      => $p->hargaAktif(),
                'status'     => $p->status_tersedia ? 'Tersedia' : 'Habis',
                'image'      => $p->fotoUrl(),
                'edit_url'   => route('admin.packages.edit', $p->id_paket_menu),
                'delete_url' => route('admin.packages.destroy', $p->id_paket_menu),
            ])
            ->values()
            ->all();

        return view('admin.menus', [
            'categories' => $categories,
            'menus'      => $menus,
            'packages'   => $packages,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
        ]);

        $slug = Str::slug($validated['nama_kategori']) ?: 'kategori-' . time();
        $existing = KategoriMenu::withTrashed()->where('slug', $slug)->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            $existing->update([
                'nama_kategori' => $validated['nama_kategori'],
                'status_aktif'  => true,
            ]);
        } else {
            KategoriMenu::create([
                'nama_kategori' => $validated['nama_kategori'],
                'slug'          => $slug,
                'urutan'        => (int) KategoriMenu::max('urutan') + 1,
                'status_aktif'  => true,
            ]);
        }

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Kategori "' . $validated['nama_kategori'] . '" berhasil ditambahkan.');
    }

    public function create(Request $request): View
    {
        $categories = KategoriMenu::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama_kategori')
            ->get();

        return view('admin.menus-form', [
            'item'       => null,
            'isPackage'  => $request->query('type') === 'package',
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $kategori = KategoriMenu::findOrFail((int) $validated['id_kategori']);
        $isPackage = $request->boolean('is_package') || Str::lower($kategori->slug) === 'paket';
        $aktif = ($validated['status'] ?? 'Aktif') === 'Aktif';
        $fotoPath = $this->uploadFoto($request);

        if ($isPackage) {
            PaketMenu::create([
                'id_kategori'        => $kategori->id_kategori,
                'nama_paket'         => $validated['nama'],
                'slug'               => $this->generateUniqueSlug(PaketMenu::class, $validated['nama'], 'id_paket_menu'),
                'foto'               => $fotoPath,
                'deskripsi'          => $validated['deskripsi'] ?? null,
                'harga'              => (int) $validated['harga'],
                'status'             => $aktif ? 'tersedia' : 'tidak_tersedia',
                'status_tersedia'    => $aktif,
                'tampil_beranda'     => false,
                'status_persetujuan' => 'disetujui',
            ]);

            return redirect()
                ->route('admin.menus')
                ->with('success', 'Paket menu "' . $validated['nama'] . '" berhasil ditambahkan.');
        }

        Menu::create([
            'id_kategori'        => $kategori->id_kategori,
            'nama_menu'          => $validated['nama'],
            'slug'               => $this->generateUniqueSlug(Menu::class, $validated['nama'], 'id_menu'),
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'foto_menu'          => $fotoPath,
            'harga'              => (int) $validated['harga'],
            'status'             => $aktif ? 'tersedia' : 'tidak_tersedia',
            'status_tersedia'    => $aktif,
            'tampil_beranda'     => false,
            'status_persetujuan' => 'disetujui',
        ]);

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Menu "' . $validated['nama'] . '" berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus-form', [
            'item'       => $menu,
            'isPackage'  => false,
            'categories' => KategoriMenu::query()->aktif()->orderBy('urutan')->orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $aktif = ($validated['status'] ?? 'Aktif') === 'Aktif';
        $fotoPath = $this->uploadFoto($request) ?? $menu->foto_menu;

        $menu->update([
            'id_kategori'        => (int) $validated['id_kategori'],
            'nama_menu'          => $validated['nama'],
            'slug'               => $this->generateUniqueSlug(Menu::class, $validated['nama'], 'id_menu', $menu->id_menu),
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'foto_menu'          => $fotoPath,
            'harga'              => (int) $validated['harga'],
            'harga_promo'        => $menu->harga_promo !== null && $menu->harga_promo <= (int) $validated['harga'] ? $menu->harga_promo : null,
            'status'             => $aktif ? 'tersedia' : 'tidak_tersedia',
            'status_tersedia'    => $aktif,
            'status_persetujuan' => 'disetujui',
            'versi'              => (int) $menu->versi + 1,
        ]);

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Menu "' . $menu->nama_menu . '" berhasil diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        DB::transaction(function () use ($menu) {
            $menu->status = 'tidak_tersedia';
            $menu->status_tersedia = false;
            $menu->save();
            $menu->delete();
        });

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Menu "' . $menu->nama_menu . '" berhasil dihapus.');
    }

    public function editPackage(PaketMenu $paket): View
    {
        return view('admin.menus-form', [
            'item'       => $paket,
            'isPackage'  => true,
            'categories' => KategoriMenu::query()->aktif()->orderBy('urutan')->orderBy('nama_kategori')->get(),
        ]);
    }

    public function updatePackage(Request $request, PaketMenu $paket): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $aktif = ($validated['status'] ?? 'Aktif') === 'Aktif';
        $fotoPath = $this->uploadFoto($request) ?? $paket->foto;

        $paket->update([
            'id_kategori'        => (int) $validated['id_kategori'],
            'nama_paket'         => $validated['nama'],
            'slug'               => $this->generateUniqueSlug(PaketMenu::class, $validated['nama'], 'id_paket_menu', $paket->id_paket_menu),
            'foto'               => $fotoPath,
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'harga'              => (int) $validated['harga'],
            'harga_promo'        => $paket->harga_promo !== null && $paket->harga_promo <= (int) $validated['harga'] ? $paket->harga_promo : null,
            'status'             => $aktif ? 'tersedia' : 'tidak_tersedia',
            'status_tersedia'    => $aktif,
            'status_persetujuan' => 'disetujui',
            'versi'              => (int) $paket->versi + 1,
        ]);

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Paket menu "' . $paket->nama_paket . '" berhasil diperbarui.');
    }

    public function destroyPackage(PaketMenu $paket): RedirectResponse
    {
        DB::transaction(function () use ($paket) {
            $paket->status = 'tidak_tersedia';
            $paket->status_tersedia = false;
            $paket->save();
            $paket->delete();
        });

        return redirect()
            ->route('admin.menus')
            ->with('success', 'Paket menu "' . $paket->nama_paket . '" berhasil dihapus.');
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'nama'        => ['required', 'string', 'max:150'],
            'id_kategori' => ['required', 'integer', 'exists:kategori_menu,id_kategori'],
            'deskripsi'   => ['nullable', 'string'],
            'harga'       => ['required', 'integer', 'min:0'],
            'status'      => ['nullable', 'in:Aktif,Nonaktif'],
            'foto'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    private function generateUniqueSlug(string $modelClass, string $nama, string $pk, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'menu';
        $slug = $base;
        $counter = 2;

        while (
            $modelClass::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where($pk, '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function uploadFoto(Request $request): ?string
    {
        if (! $request->hasFile('foto')) {
            return null;
        }

        $file = $request->file('foto');
        $dir = public_path('images/menus');

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            . '-' . time() . '.' . $file->getClientOriginalExtension();

        $file->move($dir, $filename);

        return 'images/menus/' . $filename;
    }
}
