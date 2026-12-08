<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Pengguna;
use App\Models\Poin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pengguna = DB::transaction(function () use ($validated): Pengguna {
            $pengguna = Pengguna::query()->create([
                'nama' => $validated['name'],
                'email' => $validated['email'],
                'no_hp' => $validated['phone'],
                'kata_sandi' => Hash::make($validated['password']),
                'peran' => Pengguna::PERAN_PELANGGAN,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
            ]);

            Poin::query()->create([
                'id_pengguna' => $pengguna->id_pengguna,
                'total_poin' => 0,
                'poin_hutang' => 0,
            ]);

            return $pengguna;
        });

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()
            ->route($pengguna->dashboardRouteName())
            ->with('success', 'Akun berhasil dibuat! Selamat datang di Pangrango Space.');
    }
}
