@extends($layout)

@section('title', 'Ubah Password — Pangrango Space')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="pb-4 border-b border-slate-200/80">
            <span class="block w-8 h-1 rounded-full bg-[#94DD22] mb-2"></span>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Keamanan Akun &amp; Ubah Password
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-500">
                Perbarui password akun {{ $user->nama }} ({{ $user->roleLabel() }}). Setelah berhasil, seluruh sesi pada perangkat lain akan otomatis dikeluarkan.
            </p>
        </div>

        <livewire:auth.change-password-form />
    </div>
@endsection
