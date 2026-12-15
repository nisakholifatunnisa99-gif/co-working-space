<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\Ruangan;
use App\Models\RuanganFasilitas;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(): View
    {
        $facilities = Fasilitas::query()
            ->with(['ruangan' => fn ($q) => $q->select('ruangan.id_ruangan', 'ruangan.nama_ruangan')])
            ->orderByDesc('id_fasilitas')
            ->get()
            ->map(function (Fasilitas $fac): array {
                $roomNames = $fac->ruangan->pluck('nama_ruangan')->values()->all();
                $fallbackDesc = count($roomNames) > 0
                    ? 'Tersedia di: '.implode(', ', $roomNames).'.'
                    : 'Belum terpasang pada ruangan mana pun.';

                $savedLogo = filled($fac->logo) ? trim((string) $fac->logo) : null;
                $isImageLogo = $savedLogo !== null && Str::startsWith($savedLogo, ['http://', 'https://', '/']);
                $iconName = (! $isImageLogo && $savedLogo !== null)
                    ? $savedLogo
                    : $this->resolveFacilityIcon($fac->nama_fasilitas);

                return [
                    'id' => (int) $fac->id_fasilitas,
                    'logo' => $savedLogo,
                    'logo_url' => $isImageLogo ? $savedLogo : null,
                    'is_image_logo' => $isImageLogo,
                    'icon' => $iconName,
                    'name' => $fac->nama_fasilitas,
                    'desc' => filled($fac->deskripsi) ? $fac->deskripsi : $fallbackDesc,
                    'raw_desc' => (string) ($fac->deskripsi ?? ''),
                    'rooms_count' => count($roomNames),
                    'rooms_label' => count($roomNames) > 0 ? count($roomNames).' Ruangan' : 'Belum dipakai',
                    'edit_url' => route('admin.facilities.edit', $fac),
                    'update_url' => route('admin.facilities.update', $fac),
                    'delete_url' => route('admin.facilities.destroy', $fac),
                ];
            })
            ->values()
            ->all();

        return view('admin.facilities', [
            'facilities' => $facilities,
        ]);
    }

    public function create(): View
    {
        return view('admin.facilities-form', [
            'fasilitas' => null,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateFacility($request);
        $nama = trim($validated['nama_fasilitas']);

        $exists = Fasilitas::query()
            ->whereRaw('LOWER(nama_fasilitas) = ?', [Str::lower($nama)])
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors(['nama_fasilitas' => "Fasilitas \"{$nama}\" sudah terdaftar."]);
        }

        $logoValue = filled($validated['logo'] ?? null)
            ? trim((string) $validated['logo'])
            : $this->resolveFacilityIcon($nama);

        if ($request->hasFile('logo_file')) {
            $stored = $request->file('logo_file')->store('fasilitas', 'public');
            $logoValue = '/storage/'.$stored;
        }

        $fasilitas = Fasilitas::query()->create([
            'nama_fasilitas' => $nama,
            'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim((string) $validated['deskripsi']) : null,
            'logo' => $logoValue,
        ]);

        $this->auditLog->record(
            aksi: 'tambah_fasilitas',
            modul: 'fasilitas',
            pelaku: $request->user(),
            tabelTarget: 'fasilitas',
            idTarget: $fasilitas->id_fasilitas,
            nilaiBaru: $fasilitas->only(['nama_fasilitas', 'deskripsi', 'logo']),
        );

        return redirect()
            ->route('admin.facilities')
            ->with('success', "Fasilitas \"{$fasilitas->nama_fasilitas}\" berhasil ditambahkan.");
    }

    public function edit(Fasilitas $fasilitas): View
    {
        return view('admin.facilities-form', [
            'fasilitas' => $fasilitas,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Fasilitas $fasilitas): RedirectResponse
    {
        $validated = $this->validateFacility($request, $fasilitas);
        $nama = trim($validated['nama_fasilitas']);

        $duplicate = Fasilitas::query()
            ->where('id_fasilitas', '!=', $fasilitas->id_fasilitas)
            ->whereRaw('LOWER(nama_fasilitas) = ?', [Str::lower($nama)])
            ->exists();

        if ($duplicate) {
            return back()
                ->withInput()
                ->withErrors(['nama_fasilitas' => "Fasilitas \"{$nama}\" sudah digunakan oleh fasilitas lain."]);
        }

        $oldValues = $fasilitas->only(['nama_fasilitas', 'deskripsi', 'logo']);
        $oldLogo = $fasilitas->logo;

        $logoValue = $oldLogo;
        if ($request->hasFile('logo_file')) {
            $stored = $request->file('logo_file')->store('fasilitas', 'public');
            $logoValue = '/storage/'.$stored;
        } elseif ($request->boolean('remove_logo_image')) {
            $logoValue = filled($validated['logo'] ?? null)
                ? trim((string) $validated['logo'])
                : $this->resolveFacilityIcon($nama);
        } elseif (filled($validated['logo'] ?? null)) {
            // Jika user tidak upload gambar baru dan sebelumnya pakai gambar, pertahankan gambar kecuali user mengganti ikon secara eksplisit
            $incomingLogo = trim((string) $validated['logo']);
            if (! (is_string($oldLogo) && Str::startsWith($oldLogo, '/storage/') && $incomingLogo === $oldLogo)) {
                $logoValue = $incomingLogo;
            }
        }

        $fasilitas->update([
            'nama_fasilitas' => $nama,
            'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim((string) $validated['deskripsi']) : null,
            'logo' => $logoValue,
        ]);

        if (filled($oldLogo) && $oldLogo !== $logoValue && Str::startsWith((string) $oldLogo, '/storage/')) {
            Storage::disk('public')->delete(Str::after((string) $oldLogo, '/storage/'));
        }

        $this->auditLog->record(
            aksi: 'ubah_fasilitas',
            modul: 'fasilitas',
            pelaku: $request->user(),
            tabelTarget: 'fasilitas',
            idTarget: $fasilitas->id_fasilitas,
            nilaiLama: $oldValues,
            nilaiBaru: $fasilitas->only(['nama_fasilitas', 'deskripsi', 'logo']),
        );

        return redirect()
            ->route('admin.facilities')
            ->with('success', "Fasilitas \"{$fasilitas->nama_fasilitas}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Fasilitas $fasilitas): RedirectResponse
    {
        $activeRooms = $fasilitas->ruangan()->pluck('nama_ruangan')->values()->all();

        if (count($activeRooms) > 0) {
            $roomList = implode(', ', array_slice($activeRooms, 0, 3));
            if (count($activeRooms) > 3) {
                $roomList .= ', dan lainnya';
            }

            return redirect()
                ->route('admin.facilities')
                ->with('warning', "Fasilitas \"{$fasilitas->nama_fasilitas}\" masih digunakan oleh {$roomList}. Lepas fasilitas dari ruangan terkait terlebih dahulu sebelum menghapus.");
        }

        $nama = $fasilitas->nama_fasilitas;
        $admin = $request->user();

        DB::transaction(function () use ($fasilitas, $admin): void {
            $oldValues = $fasilitas->only(['nama_fasilitas', 'deskripsi']);

            // Bersihkan relasi pivot pada ruangan yang sudah soft-deleted agar ON DELETE RESTRICT aman
            $trashedRoomIds = Ruangan::onlyTrashed()->pluck('id_ruangan');
            if ($trashedRoomIds->isNotEmpty()) {
                RuanganFasilitas::query()
                    ->where('id_fasilitas', $fasilitas->id_fasilitas)
                    ->whereIn('id_ruangan', $trashedRoomIds)
                    ->delete();
            }

            $fasilitas->delete();

            $this->auditLog->record(
                aksi: 'hapus_fasilitas',
                modul: 'fasilitas',
                pelaku: $admin,
                tabelTarget: 'fasilitas',
                idTarget: $fasilitas->id_fasilitas,
                nilaiLama: $oldValues,
            );
        });

        return redirect()
            ->route('admin.facilities')
            ->with('success', "Fasilitas \"{$nama}\" berhasil dihapus.");
    }

    private function resolveFacilityIcon(string $namaFasilitas): string
    {
        $lower = Str::lower($namaFasilitas);

        return match (true) {
            str_contains($lower, 'wifi') || str_contains($lower, 'wi-fi') => 'lucide:wifi',
            str_contains($lower, 'tv') || str_contains($lower, 'display') || str_contains($lower, 'proyektor') => 'lucide:tv',
            str_contains($lower, 'whiteboard') || str_contains($lower, 'papan') => 'lucide:presentation',
            str_contains($lower, 'ac') || str_contains($lower, 'air conditioning') => 'lucide:wind',
            str_contains($lower, 'kontak') || str_contains($lower, 'listrik') => 'lucide:plug-zap',
            str_contains($lower, 'cafe') || str_contains($lower, 'kopi') || str_contains($lower, 'air') => 'lucide:coffee',
            str_contains($lower, 'sofa') || str_contains($lower, 'kursi') || str_contains($lower, 'meja') => 'lucide:armchair',
            default => 'lucide:sparkles',
        };
    }

    private function validateFacility(Request $request, ?Fasilitas $fasilitas = null): array
    {
        return $request->validate([
            'nama_fasilitas' => [
                'required',
                'string',
                'max:100',
                Rule::unique('fasilitas', 'nama_fasilitas')->ignore($fasilitas?->id_fasilitas, 'id_fasilitas'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'logo' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_logo_image' => ['nullable', 'boolean'],
        ], [
            'nama_fasilitas.required' => 'Nama fasilitas wajib diisi.',
            'nama_fasilitas.unique' => 'Nama fasilitas sudah terdaftar.',
            'nama_fasilitas.max' => 'Nama fasilitas maksimal 100 karakter.',
            'logo_file.mimes' => 'Logo fasilitas harus berupa gambar (JPG, PNG, WEBP, atau SVG).',
            'logo_file.max' => 'Ukuran logo fasilitas maksimal 2 MB.',
        ]);
    }
}
