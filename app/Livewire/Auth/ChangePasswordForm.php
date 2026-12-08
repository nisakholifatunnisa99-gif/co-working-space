<?php

namespace App\Livewire\Auth;

use App\Models\Pengguna;
use App\Services\AuditLogService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ChangePasswordForm extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $penggunaId;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $successMessage = null;

    public function mount(): void
    {
        /** @var Pengguna $user */
        $user = Auth::user();
        $this->authorize('changePassword', $user);

        $this->penggunaId = (int) $user->id_pengguna;
    }

    public function updatePassword(AuditLogService $auditLog): void
    {
        $this->successMessage = null;

        /** @var Pengguna $pengguna */
        $pengguna = Pengguna::query()->findOrFail($this->penggunaId);

        // Wajib otorisasi ulang di dalam setiap action method Livewire 3
        $this->authorize('changePassword', $pengguna);

        $validated = $this->validate(
            [
                'current_password' => ['required', 'string'],
                'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
            ],
            [
                'current_password.required' => 'Password saat ini wajib diisi.',
                'password.required' => 'Password baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
                'password.different' => 'Password baru harus berbeda dari password saat ini.',
                'password.min' => 'Password baru minimal terdiri dari 8 karakter.',
            ]
        );

        if (! Hash::check($validated['current_password'], $pengguna->kata_sandi)) {
            $this->addError('current_password', 'Password saat ini tidak sesuai.');

            return;
        }

        $pengguna->forceFill([
            'kata_sandi' => Hash::make($validated['password']),
            'token_ingat_saya' => Str::random(60),
        ])->save();

        Auth::setUser($pengguna->fresh());
        Auth::logoutOtherDevices($validated['password']);

        $auditLog->record(
            aksi: 'ubah_password_mandiri',
            modul: 'autentikasi',
            pelaku: $pengguna,
            tabelTarget: 'pengguna',
            idTarget: (int) $pengguna->id_pengguna,
            nilaiBaru: ['sesi_lain_dikeluarkan' => true],
            alamatIp: request()->ip()
        );

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->successMessage = 'Password berhasil diperbarui dan sesi di perangkat lain telah dikeluarkan.';
    }

    public function render(): View
    {
        return view('livewire.auth.change-password-form');
    }
}
