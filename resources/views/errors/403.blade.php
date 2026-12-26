<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>Akses Ditolak (403) — Pangrango Space</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @include('partials.theme-styles')
    <style>
        body { font-family: "Inter", ui-sans-serif, system-ui, sans-serif; }
        .font-display { font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-[#F4F6EE] text-[#1B3800] flex items-center justify-center p-5">
    @php
        $user = auth()->user();
        $homeUrl = $user && method_exists($user, 'dashboardRouteName')
            ? route($user->dashboardRouteName())
            : route('home');
        $message = $exception?->getMessage() ?: 'Akses ditolak: peran Anda tidak memiliki hak akses pada halaman atau fitur ini.';
    @endphp

    <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 sm:p-8 shadow-sm text-center space-y-5">
        <div class="mx-auto w-14 h-14 rounded-2xl bg-red-50 border border-red-200 flex items-center justify-center text-red-600 font-display text-xl font-extrabold">
            403
        </div>

        <div class="space-y-2">
            <h1 class="font-display text-xl sm:text-2xl font-extrabold text-[#1B3800] tracking-tight">
                Akses Tidak Diizinkan
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                {{ $message }}
            </p>
            <p class="text-[11px] text-slate-400">
                Hubungi Super Admin apabila Anda memerlukan perubahan hak akses pada modul ini.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5 pt-2">
            <a
                href="{{ $homeUrl }}"
                class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-display text-xs font-bold transition-colors"
            >
                Kembali ke Beranda
            </a>
            <button
                type="button"
                onclick="window.history.back()"
                class="w-full sm:w-auto px-5 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E]/60 text-[#1B3800] font-display text-xs font-bold transition-colors cursor-pointer"
            >
                Halaman Sebelumnya
            </button>
        </div>
    </div>
</body>
</html>
