<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Tema & Warna Global — Pangrango Space
    |--------------------------------------------------------------------------
    |
    | Ubah kode warna HEX di file ini untuk mengganti tampilan warna di seluruh
    | halaman web (halaman publik, login/register, dan 6 dashboard role) tanpa
    | perlu mengedit banyak file Blade satu per satu.
    |
    | Tips:
    | - Pastikan format warna menggunakan HEX 6 digit, contoh: '#1B3800'.
    | - Bagian 'brand' mengubah palet warna utama di seluruh situs secara global.
    | - Bagian 'header', 'sidebar', 'footer', 'button', 'text', dan 'card'
    |   memungkinkan penyesuaian warna komponen tertentu secara spesifik.
    | - Jika aplikasi memakai config cache, jalankan: php artisan config:clear
    |
    */

    'brand' => [
        // Warna gelap utama (judul, tombol gelap, tab aktif, border utama)
        'primary' => '#1B3800',

        // Warna saat hover di tombol gelap
        'primary_hover' => '#274F02',

        // Variasi hijau gelap untuk teks logo & aksen sekunder
        'forest' => '#17361F',

        // Warna aksen utama (tombol aksi utama, ring fokus, highlight aktif)
        'accent' => '#94DD22',

        // Warna saat hover di tombol aksi utama
        'accent_hover' => '#83CA10',

        // Warna highlight lembut (badge, hover menu tombol, pill status)
        'accent_soft' => '#D7F59E',

        // Warna teks aksen hijau daun (estimasi poin, label positif, ikon aksen)
        'accent_text' => '#5B8E09',

        // Warna permukaan lembut (latar header dashboard, sidebar, kotak info)
        'surface_soft' => '#F4F6EE',

        // Variasi permukaan tipis (input search, baris aktif ringan)
        'surface_subtle' => '#F8FAF4',
        'surface_tint' => '#F7FAF1',
        'surface_light' => '#E2F4C7',

        // Warna border kartu/kotak brand
        'border' => '#C3E69A',
    ],

    'header' => [
        // Header / Navbar halaman publik (Home, About, Menu, Coworking, FAQ)
        'public_bg' => '#FFFFFF',
        'public_text' => '#17361F',
        'public_link' => '#334155',
        'public_link_active' => '#1B3800',
        'public_underline' => '#94DD22',

        // Topbar / Header di semua dashboard role
        'dashboard_bg' => '#F4F6EE',
        'dashboard_text' => '#1B3800',
    ],

    'sidebar' => [
        // Sidebar drawer di seluruh dashboard (Customer, Admin, Kasir, Finance, Owner, Super Admin)
        'bg' => '#F4F6EE',
        'text' => '#1B3800',
        'active_bg' => '#1B3800',
        'active_text' => '#FFFFFF',
        'hover_bg' => '#D7F59E',
    ],

    'footer' => [
        // Footer halaman publik
        'bg' => '#1A3C0E',
        'text' => '#FFFFFF',
        'accent' => '#94DD22',
        'icon' => '#94E214',
    ],

    'button' => [
        // Tombol aksi utama (contoh: Bayar & Pesan, Simpan, Masuk)
        'primary_bg' => '#94DD22',
        'primary_hover' => '#83CA10',
        'primary_text' => '#1B3800',

        // Tombol gelap / konfirmasi (contoh: Pesan Sekarang, Menu Dashboard, Terapkan)
        'dark_bg' => '#1B3800',
        'dark_hover' => '#274F02',
        'dark_text' => '#FFFFFF',

        // Tombol bahaya / Keluar Akun
        'danger_bg' => '#DC2626',
        'danger_hover' => '#B91C1C',
    ],

    'text' => [
        // Warna tipografi utama di seluruh halaman
        'heading' => '#1B3800',
        'body' => '#333333',
        'muted' => '#64748B',
        'accent' => '#5B8E09',
    ],

    'card' => [
        // Warna kartu & panel konten
        'bg' => '#FFFFFF',
        'soft_bg' => '#F4F6EE',
        'border' => '#C3E69A',
    ],

    'fonts' => [
        // Jenis font dari Google Fonts (otomatis dimuat oleh sistem saat diganti).
        // Contoh font populer: 'Plus Jakarta Sans', 'Poppins', 'Outfit', 'Montserrat', 'DM Sans', 'Nunito', 'Manrope'
        'heading' => 'Plus Jakarta Sans',
        'body' => 'Inter',
    ],
];
