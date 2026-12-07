<?php

namespace App\Http\Controllers;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PaketMenu;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicMenuController extends Controller
{
    public function index(): View
    {
        $categories = KategoriMenu::query()
            ->where('status_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id_kategori')
            ->get()
            ->map(fn (KategoriMenu $kat): array => [
                'slug' => Str::slug($kat->nama_kategori),
                'label' => $kat->nama_kategori,
            ])
            ->prepend(['slug' => 'semua', 'label' => 'Semua'])
            ->values()
            ->all();

        $paketItems = PaketMenu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->map(fn (PaketMenu $paket): object => $this->formatPaketCard($paket));

        $menuItems = Menu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_menu')
            ->get()
            ->map(fn (Menu $menu): object => $this->formatMenuCard($menu));

        $menus = $paketItems->concat($menuItems)->values();

        return view('pages.menu', [
            'categories' => $categories,
            'menus' => $menus,
        ]);
    }

    public function show(string $identifier): View
    {
        $resolved = $this->findApprovedItem($identifier);

        if ($resolved === null) {
            abort(404);
        }

        if ($resolved instanceof PaketMenu) {
            $menuObject = $this->formatPaketDetail($resolved);
            $currentKey = 'paket:'.$resolved->id_paket_menu;
            $currentCategoryId = (int) $resolved->id_kategori;
        } else {
            $menuObject = $this->formatMenuDetail($resolved);
            $currentKey = 'menu:'.$resolved->id_menu;
            $currentCategoryId = (int) $resolved->id_kategori;
        }

        $recommendations = $this->buildRecommendations($currentKey, $currentCategoryId);

        return view('pages.menu-detail', [
            'menu' => $menuObject,
            'recommendations' => $recommendations,
        ]);
    }

    private function findApprovedItem(string $identifier): Menu|PaketMenu|null
    {
        if (preg_match('/^paket-(\d+)$/', $identifier, $matches)) {
            return PaketMenu::query()
                ->with(['kategori', 'detailPaket.menu'])
                ->where('id_paket_menu', (int) $matches[1])
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->first();
        }

        $paketBySlug = PaketMenu::query()
            ->with(['kategori', 'detailPaket.menu'])
            ->where('slug', $identifier)
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->first();

        if ($paketBySlug !== null) {
            return $paketBySlug;
        }

        $menuBySlug = Menu::query()
            ->with('kategori')
            ->where('slug', $identifier)
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->first();

        if ($menuBySlug !== null) {
            return $menuBySlug;
        }

        if (ctype_digit($identifier)) {
            $numericId = (int) $identifier;

            $menuById = Menu::query()
                ->with('kategori')
                ->where('id_menu', $numericId)
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->first();

            if ($menuById !== null) {
                return $menuById;
            }

            return PaketMenu::query()
                ->with(['kategori', 'detailPaket.menu'])
                ->where('id_paket_menu', $numericId)
                ->where('status_persetujuan', 'disetujui')
                ->where('status_tersedia', true)
                ->first();
        }

        return null;
    }

    private function buildRecommendations(string $currentKey, int $currentCategoryId): Collection
    {
        $allCandidates = collect();

        PaketMenu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_paket_menu')
            ->get()
            ->each(function (PaketMenu $paket) use ($allCandidates): void {
                $allCandidates->push([
                    'key' => 'paket:'.$paket->id_paket_menu,
                    'category_id' => (int) $paket->id_kategori,
                    'item' => $this->formatPaketCard($paket),
                ]);
            });

        Menu::query()
            ->with('kategori')
            ->where('status_persetujuan', 'disetujui')
            ->where('status_tersedia', true)
            ->orderBy('id_menu')
            ->get()
            ->each(function (Menu $menu) use ($allCandidates): void {
                $allCandidates->push([
                    'key' => 'menu:'.$menu->id_menu,
                    'category_id' => (int) $menu->id_kategori,
                    'item' => $this->formatMenuCard($menu),
                ]);
            });

        return $allCandidates
            ->reject(fn (array $row): bool => $row['key'] === $currentKey)
            ->sortByDesc(fn (array $row): int => $row['category_id'] === $currentCategoryId ? 1 : 0)
            ->take(3)
            ->pluck('item')
            ->values();
    }

    private function formatMenuCard(Menu $menu): object
    {
        $meta = is_array($menu->label_menu) ? $menu->label_menu : [];
        $badge = $meta['badge'] ?? (array_is_list($meta) ? ($meta[0] ?? null) : null);

        return (object) [
            'id' => $menu->slug,
            'db_id' => $menu->id_menu,
            'type' => 'menu',
            'name' => $menu->nama_menu,
            'description' => $menu->deskripsi ?? '',
            'price' => (int) ($menu->harga_promo ?? $menu->harga),
            'original_price' => (int) $menu->harga,
            'badge' => $badge,
            'category' => $menu->kategori?->nama_kategori ?? 'Menu',
            'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
        ];
    }

    private function formatPaketCard(PaketMenu $paket): object
    {
        return (object) [
            'id' => $paket->slug,
            'db_id' => $paket->id_paket_menu,
            'type' => 'paket',
            'name' => $paket->nama_paket,
            'description' => $paket->deskripsi ?? '',
            'price' => (int) ($paket->harga_promo ?? $paket->harga),
            'original_price' => (int) $paket->harga,
            'badge' => $paket->tampil_beranda ? 'Best Seller' : 'Paket Hemat',
            'category' => $paket->kategori?->nama_kategori ?? 'Paket',
            'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
        ];
    }

    private function formatMenuDetail(Menu $menu): object
    {
        $meta = is_array($menu->label_menu) ? $menu->label_menu : [];
        $effectivePrice = (int) ($menu->harga_promo ?? $menu->harga);

        $sizes = is_array($meta['sizes'] ?? null) && count($meta['sizes']) > 0
            ? $meta['sizes']
            : [['label' => 'Reguler', 'price' => $effectivePrice]];

        $servings = is_array($meta['servings'] ?? null) ? $meta['servings'] : [];

        return (object) [
            'id' => $menu->slug,
            'db_id' => $menu->id_menu,
            'type' => 'menu',
            'name' => $menu->nama_menu,
            'category' => $menu->kategori?->nama_kategori ?? 'Menu',
            'sub_category' => $meta['sub_category'] ?? ($menu->kategori?->nama_kategori ?? 'Menu Cafe'),
            'flavor_profile' => $meta['flavor_profile'] ?? 'Cita rasa khas buatan dapur Pangrango Space.',
            'description' => $menu->deskripsi ?? '',
            'price' => $effectivePrice,
            'image' => $this->resolveImageUrl($menu->foto_menu, 'images/latte.jpg'),
            'servings' => $servings,
            'sizes' => $sizes,
        ];
    }

    private function formatPaketDetail(PaketMenu $paket): object
    {
        $effectivePrice = (int) ($paket->harga_promo ?? $paket->harga);

        $bundleItems = $paket->detailPaket
            ->map(fn ($detail): ?string => $detail->menu
                ? "{$detail->jumlah}x {$detail->menu->nama_menu}"
                : null)
            ->filter()
            ->implode(' + ');

        return (object) [
            'id' => $paket->slug,
            'db_id' => $paket->id_paket_menu,
            'type' => 'paket',
            'name' => $paket->nama_paket,
            'category' => $paket->kategori?->nama_kategori ?? 'Paket',
            'sub_category' => 'Combo Meal & Drink',
            'flavor_profile' => $bundleItems !== ''
                ? "Termasuk paket hemat: {$bundleItems}."
                : 'Paket combo hemat pilihan dapur Pangrango Space.',
            'description' => $paket->deskripsi ?? '',
            'price' => $effectivePrice,
            'image' => $this->resolveImageUrl($paket->foto_paket, 'images/sandwich.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler Combo', 'price' => $effectivePrice],
            ],
        ];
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
