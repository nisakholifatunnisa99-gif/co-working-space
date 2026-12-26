<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>429 — Terlalu Banyak Permintaan | Pangrango Space</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://code.iconify.design/iconify-icon/3.0.5/iconify-icon.min.js"></script>
    @include('partials.theme-styles')
</head>
<body class="min-h-screen bg-[#F7F9F5] text-[#333333] antialiased flex items-center justify-center p-4" style="font-family:'Inter',sans-serif;">
    @php
        $retryAfter = null;
        if (isset($exception) && method_exists($exception, 'getHeaders')) {
            $retryAfter = $exception->getHeaders()['Retry-After'] ?? null;
        }
    @endphp

    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200 p-7 sm:p-8 shadow-xl text-center">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center">
            <iconify-icon icon="lucide:shield-alert" width="28" height="28"></iconify-icon>
        </div>

        <p class="mt-4 text-xs font-bold uppercase tracking-widest text-[#5b8e09]">HTTP 429 &bull; Batas Permintaan</p>
        <h1 class="mt-1 text-2xl font-extrabold text-[#1B3800]" style="font-family:'Plus Jakarta Sans',sans-serif;">
            Terlalu Banyak Permintaan
        </h1>

        <p class="mt-3 text-xs sm:text-sm text-slate-600 leading-relaxed">
            Demi keamanan akun, permintaan Anda dibatasi sementara (contoh: jeda kirim ulang OTP <strong>60 detik</strong> &amp; maksimal <strong>5×/jam</strong>, atau login maksimal <strong>5×/menit</strong>).
        </p>

        @if ($retryAfter)
            <div class="mt-4 px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                Silakan coba kembali dalam sekitar <strong>{{ $retryAfter }} detik</strong>.
            </div>
        @endif

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-2.5">
            <a
                href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs sm:text-sm transition-all"
            >
                &larr; Kembali
            </a>
            <a
                href="{{ route('home') }}"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 hover:bg-slate-50 text-[#1B3800] font-semibold text-xs sm:text-sm transition-all"
            >
                Ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
