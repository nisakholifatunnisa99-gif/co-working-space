<?php

namespace Database\Seeders;

use App\Models\AturanPoin;
use App\Models\DetailPaketMenu;
use App\Models\Faq;
use App\Models\Fasilitas;
use App\Models\JamOperasionalRuangan;
use App\Models\KategoriMenu;
use App\Models\KursiRuangan;
use App\Models\Menu;
use App\Models\MenuBonusRuangan;
use App\Models\PaketMenu;
use App\Models\PengaturanSistem;
use App\Models\Pengguna;
use App\Models\Poin;
use App\Models\Ruangan;
use App\Models\RuanganFasilitas;
use App\Models\TarifRuangan;
use App\Services\RolePermissionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $demoPassword = Hash::make('Password123!');

        // 1. Akun Demo 6 Role + 1 Akun Sistem Walk-in (Nonaktif)
        $demoUsers = [
            [
                'nama' => 'Hendra Kusuma',
                'email' => 'owner@pangrangoweb.id',
                'no_hp' => '081210000001',
                'peran' => Pengguna::PERAN_OWNER,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Aldi Pratama',
                'email' => 'superadmin@pangrangoweb.id',
                'no_hp' => '081210000002',
                'peran' => Pengguna::PERAN_SUPERADMIN,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Bagas Wijaya',
                'email' => 'admin@pangrangoweb.id',
                'no_hp' => '081210000003',
                'peran' => Pengguna::PERAN_ADMIN,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Rina Oktavia',
                'email' => 'finance@pangrangoweb.id',
                'no_hp' => '081210000004',
                'peran' => Pengguna::PERAN_FINANCE,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Barista Nadia',
                'email' => 'kasir@pangrangoweb.id',
                'no_hp' => '081210000005',
                'peran' => Pengguna::PERAN_KASIR,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Dina Aulia',
                'email' => 'pelanggan@pangrangoweb.id',
                'no_hp' => '081210000006',
                'peran' => Pengguna::PERAN_PELANGGAN,
                'status_aktif' => true,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => $demoPassword,
            ],
            [
                'nama' => 'Walk-in Guest',
                'email' => Pengguna::WALKIN_EMAIL,
                'no_hp' => null,
                'peran' => Pengguna::PERAN_PELANGGAN,
                'status_aktif' => false,
                'status_persetujuan' => Pengguna::PERSETUJUAN_DISETUJUI,
                'kata_sandi' => Hash::make(Str::random(40)),
            ],
        ];

        $seededUsers = [];
        foreach ($demoUsers as $userData) {
            $user = Pengguna::query()->updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'email_terverifikasi_pada' => $userData['status_aktif'] ? now() : null,
                ])
            );
            $seededUsers[$userData['email']] = $user;
        }

        // Saldo poin awal pelanggan demo
        Poin::query()->updateOrCreate(
            ['id_pengguna' => $seededUsers['pelanggan@pangrangoweb.id']->id_pengguna],
            ['total_poin' => 320, 'poin_hutang' => 0]
        );

        // 2. Aturan Poin v1 (Default Aktif)
        AturanPoin::query()->updateOrCreate(
            ['versi' => 1],
            [
                'nominal_per_poin' => 10000,
                'poin_diperoleh' => 1,
                'nilai_rupiah_per_poin' => 100,
                'minimal_tukar_poin' => 10,
                'maksimal_persen_potong' => 30,
                'status_aktif' => true,
            ]
        );

        // 3. Pengaturan Sistem (Aturan Operasional + CMS & SEO Publik)
        $pengaturanList = [
            'durasi_hold_menit' => ['nilai' => 15],
            'batas_reschedule_jam' => ['nilai' => 24],
            'batas_refund_jam' => ['nilai' => 24],
            'maks_reschedule' => ['nilai' => 2],
            'maks_hari_booking_kedepan' => ['nilai' => 30],
            'persen_potongan_refund' => ['nilai' => 10],
            'persen_pajak' => ['nilai' => 0],
            'grace_no_show_menit' => ['nilai' => 30],
            'auto_checkout_menit' => ['nilai' => 30],
            'nama_kafe' => ['nilai' => 'Pangrango Space — Coffee & Work'],
            'alamat_kafe' => ['nilai' => 'Jl. Pangrango No. 18, Bogor Tengah, Kota Bogor, Jawa Barat 16128'],
            'telepon_kafe' => ['nilai' => '+62 812-1000-2026'],
            'konten_hero' => [
                'judul' => 'Where Good Ideas Find Their Place',
                'subjudul' => 'Coworking space tenang dengan racikan kopi spesialti di jantung Kota Bogor.',
            ],
            'konten_tentang' => [
                'ringkasan' => 'Pangrango Space memadukan ruang kerja ergonomis, internet berkecepatan tinggi, dan coffee bar artisan dalam satu atap.',
                'jam_operasional' => 'Setiap Hari, 08:00 – 22:00 WIB',
            ],
            'link_maps' => ['url' => 'https://maps.google.com/?q=Pangrango+Space+Bogor'],
            'sosial_media' => [
                'instagram' => 'https://instagram.com/pangrangospace',
                'whatsapp' => 'https://wa.me/6281210002026',
            ],
            'meta_seo_default' => [
                'title' => 'Pangrango Space — Cafe & Coworking Space Bogor',
                'description' => 'Pesan ruang meeting private, shared desk coworking, dan menu kopi spesialti secara online di Pangrango Space Bogor.',
            ],
        ];

        foreach ($pengaturanList as $kunci => $nilai) {
            PengaturanSistem::query()->updateOrCreate(
                ['kunci_pengaturan' => $kunci],
                ['nilai_pengaturan' => $nilai, 'versi' => 1]
            );
        }

        // 4. Master Fasilitas
        $fasilitasDefs = [
            'Wifi berkecepatan tinggi' => 'lucide:wifi',
            'Stop kontak tiap meja' => 'lucide:plug-zap',
            'Sofa dan tempat duduk yang nyaman' => 'lucide:armchair',
            'Meja & kursi kerja ergonomis' => 'lucide:armchair',
            'Lampu meja pribadi' => 'lucide:sparkles',
            'Layar Display / Smart TV & HDMI' => 'lucide:tv',
            'Ruang tertutup & kedap suara' => 'lucide:sparkles',
            'Whiteboard & spidol' => 'lucide:presentation',
            'Air conditioning' => 'lucide:wind',
            'Akses menu cafe & gratis air mineral' => 'lucide:coffee',
        ];

        $fasilitasMap = [];
        foreach ($fasilitasDefs as $namaFasilitas => $defaultLogo) {
            $fasilitas = Fasilitas::query()->firstOrCreate(
                ['nama_fasilitas' => $namaFasilitas],
                ['logo' => $defaultLogo]
            );
            if (blank($fasilitas->logo)) {
                $fasilitas->update(['logo' => $defaultLogo]);
            }
            $fasilitasMap[$namaFasilitas] = $fasilitas;
        }

        // 5. Master Ruangan, Kursi (A1..D4), Tarif 3 Tingkat & Jam Operasional
        // Disinkronkan 100% dengan katalog Frontend & aset foto public/images/
        $adminId = $seededUsers['admin@pangrangoweb.id']->id_pengguna;

        $ruanganData = [
            [
                'nama_ruangan' => 'Chill Corner',
                'slug' => 'chill-corner',
                'deskripsi' => 'Area duduk santai (sofa atau bean bag) untuk kerja ringan, membaca, atau mengobrol santai sambil ngopi.',
                'jenis_ruangan' => 'private',
                'kapasitas' => 4,
                'foto_ruangan' => 'images/chill.jpg',
                'fasilitas' => [
                    'Wifi berkecepatan tinggi',
                    'Stop kontak tiap meja',
                    'Sofa dan tempat duduk yang nyaman',
                    'Layar Display / Smart TV & HDMI',
                    'Air conditioning',
                    'Akses menu cafe & gratis air mineral',
                ],
                'tarif' => [
                    'per_jam' => ['harga' => 40000, 'min' => 60, 'max' => 480],
                    'sesi_4_jam' => ['harga' => 144000, 'min' => 240, 'max' => 240],
                    'seharian_8_jam' => ['harga' => 256000, 'min' => 480, 'max' => 480],
                ],
                'kursi' => false,
            ],
            [
                'nama_ruangan' => 'Shared Spot',
                'slug' => 'shared-spot',
                'deskripsi' => 'Meja individu di ruang terbuka (hot desking) untuk pengunjung yang bekerja sendiri dengan sistem sewa per kursi.',
                'jenis_ruangan' => 'shared',
                'kapasitas' => 16,
                'foto_ruangan' => 'images/share.jpg',
                'fasilitas' => [
                    'Wifi berkecepatan tinggi',
                    'Stop kontak tiap meja',
                    'Meja & kursi kerja ergonomis',
                    'Lampu meja pribadi',
                    'Air conditioning',
                    'Akses menu cafe & gratis air mineral',
                ],
                'tarif' => [
                    'per_jam' => ['harga' => 50000, 'min' => 60, 'max' => 480],
                    'sesi_4_jam' => ['harga' => 180000, 'min' => 240, 'max' => 240],
                    'seharian_8_jam' => ['harga' => 320000, 'min' => 480, 'max' => 480],
                ],
                'kursi' => true,
            ],
            [
                'nama_ruangan' => 'Private Space',
                'slug' => 'private-space',
                'deskripsi' => 'Ruangan tertutup dan kedap suara untuk rapat tim, kelas kecil, atau acara privat tanpa terganggu suasana kafe.',
                'jenis_ruangan' => 'private',
                'kapasitas' => 10,
                'foto_ruangan' => 'images/private.jpg',
                'fasilitas' => [
                    'Wifi berkecepatan tinggi',
                    'Ruang tertutup & kedap suara',
                    'Layar Display / Smart TV & HDMI',
                    'Whiteboard & spidol',
                    'Air conditioning',
                    'Akses menu cafe & gratis air mineral',
                ],
                'tarif' => [
                    'per_jam' => ['harga' => 200000, 'min' => 60, 'max' => 480],
                    'sesi_4_jam' => ['harga' => 720000, 'min' => 240, 'max' => 240],
                    'seharian_8_jam' => ['harga' => 1280000, 'min' => 480, 'max' => 480],
                ],
                'kursi' => false,
            ],
        ];

        $seededRuangan = [];
        foreach ($ruanganData as $item) {
            $ruangan = Ruangan::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'nama_ruangan' => $item['nama_ruangan'],
                    'deskripsi' => $item['deskripsi'],
                    'jenis_ruangan' => $item['jenis_ruangan'],
                    'kapasitas' => $item['kapasitas'],
                    'harga_ruangan' => $item['tarif']['per_jam']['harga'],
                    'foto_ruangan' => $item['foto_ruangan'],
                    'status_persetujuan' => 'disetujui',
                    'id_pengaju' => $adminId,
                    'status_aktif' => true,
                    'versi' => 1,
                ]
            );
            $seededRuangan[$item['slug']] = $ruangan;

            foreach ($item['fasilitas'] as $namaFas) {
                RuanganFasilitas::query()->firstOrCreate([
                    'id_ruangan' => $ruangan->id_ruangan,
                    'id_fasilitas' => $fasilitasMap[$namaFas]->id_fasilitas,
                ]);
            }

            foreach ($item['tarif'] as $namaPaket => $tarifInfo) {
                TarifRuangan::query()->updateOrCreate(
                    [
                        'id_ruangan' => $ruangan->id_ruangan,
                        'nama_paket' => $namaPaket,
                        'berlaku_sampai' => null,
                    ],
                    [
                        'harga_tarif' => $tarifInfo['harga'],
                        'durasi_minimal' => $tarifInfo['min'],
                        'durasi_maksimal' => $tarifInfo['max'],
                        'berlaku_mulai' => now()->startOfDay(),
                        'versi' => 1,
                    ]
                );
            }

            for ($hari = 0; $hari <= 6; $hari++) {
                JamOperasionalRuangan::query()->updateOrCreate(
                    [
                        'id_ruangan' => $ruangan->id_ruangan,
                        'hari_dalam_minggu' => $hari,
                    ],
                    [
                        'jam_buka' => '08:00:00',
                        'jam_tutup' => '22:00:00',
                        'status_buka' => true,
                    ]
                );
            }

            if ($item['kursi']) {
                $zones = [
                    'A' => 'MEJA ZONA A',
                    'B' => 'MEJA ZONA B',
                    'C' => 'MEJA ZONA C',
                    'D' => 'MEJA ZONA D',
                ];
                foreach ($zones as $row => $zona) {
                    for ($col = 1; $col <= 4; $col++) {
                        KursiRuangan::query()->updateOrCreate(
                            [
                                'id_ruangan' => $ruangan->id_ruangan,
                                'kode_kursi' => $row.$col,
                            ],
                            [
                                'zona_meja' => $zona,
                                'keterangan' => "Meja kerja {$row} — Kursi {$row}{$col}",
                                'status_aktif' => true,
                            ]
                        );
                    }
                }
            }
        }

        // 6. Kategori Menu (6 kategori sesuai katalog Frontend)
        $kategoriData = [
            ['nama' => 'Coffee', 'slug' => 'coffee', 'urutan' => 1],
            ['nama' => 'Non-Coffee', 'slug' => 'non-coffee', 'urutan' => 2],
            ['nama' => 'Pastry', 'slug' => 'pastry', 'urutan' => 3],
            ['nama' => 'Main', 'slug' => 'main', 'urutan' => 4],
            ['nama' => 'Snack', 'slug' => 'snack', 'urutan' => 5],
            ['nama' => 'Paket', 'slug' => 'paket', 'urutan' => 6],
        ];

        $kategoriMap = [];
        foreach ($kategoriData as $kat) {
            $kategoriMap[$kat['slug']] = KategoriMenu::query()->updateOrCreate(
                ['slug' => $kat['slug']],
                [
                    'nama_kategori' => $kat['nama'],
                    'urutan' => $kat['urutan'],
                    'status_aktif' => true,
                ]
            );
        }

        // 7. 18 Menu Satuan (100% sesuai katalog Frontend + foto asli di public/images/)
        $menuData = [
            [
                'kategori' => 'coffee',
                'nama_menu' => 'Butterscotch Sea Salt Latte',
                'slug' => 'butterscotch-sea-salt-latte',
                'deskripsi' => 'Espresso, Susu Creamy, Sirup Butterscotch, dan Sea Salt Foam yang gurih lembut.',
                'foto_menu' => 'images/latte.jpg',
                'harga' => 35000,
                'harga_promo' => null,
                'tampil_beranda' => true,
                'label_menu' => [
                    'badge' => 'Signature',
                    'sub_category' => 'Signature Coffee',
                    'flavor_profile' => 'Manis karamel, creamy, buttery, dengan sentuhan gurih.',
                    'servings' => [
                        ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                        ['key' => 'hot', 'label' => 'Panas (Hot)'],
                    ],
                    'sizes' => [
                        ['label' => 'Reguler (250 ml)', 'price' => 35000],
                        ['label' => 'Large (350 ml)', 'price' => 41000],
                    ],
                ],
            ],
            [
                'kategori' => 'coffee',
                'nama_menu' => 'Iced Pangrango Americano',
                'slug' => 'iced-pangrango-americano',
                'deskripsi' => 'Double shot espresso arabika Pangrango dengan air mineral dingin yang bold & segar.',
                'foto_menu' => 'images/americano.jpg',
                'harga' => 20000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Classic Espresso',
                    'flavor_profile' => 'Bold, clean, sedikit floral dengan aftertaste cokelat hitam.',
                    'servings' => [
                        ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                        ['key' => 'hot', 'label' => 'Panas (Hot)'],
                    ],
                    'sizes' => [
                        ['label' => 'Reguler (250 ml)', 'price' => 20000],
                        ['label' => 'Large (350 ml)', 'price' => 26000],
                    ],
                ],
            ],
            [
                'kategori' => 'coffee',
                'nama_menu' => 'Hot Artisan Caffe Latte',
                'slug' => 'hot-artisan-caffe-latte',
                'deskripsi' => 'Espresso single origin berpadu susu steamed halus dengan sentuhan latte art hangat.',
                'foto_menu' => 'images/butterscotch.jpg',
                'harga' => 30000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Signature',
                    'sub_category' => 'Signature Coffee',
                    'flavor_profile' => 'Creamy susu steamed halus dengan aroma espresso seimbang.',
                    'servings' => [
                        ['key' => 'hot', 'label' => 'Panas (Hot)'],
                        ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                    ],
                    'sizes' => [
                        ['label' => 'Reguler (250 ml)', 'price' => 30000],
                        ['label' => 'Large (350 ml)', 'price' => 36000],
                    ],
                ],
            ],
            [
                'kategori' => 'non-coffee',
                'nama_menu' => 'Lychee Mint Iced Tea',
                'slug' => 'lychee-mint-iced-tea',
                'deskripsi' => 'Teh seduh premium dengan buah leci utuh manis dan daun mint dingin menyegarkan.',
                'foto_menu' => 'images/lctea.jpg',
                'harga' => 28000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Favorit',
                    'sub_category' => 'Artisan Tea',
                    'flavor_profile' => 'Manis segar buah leci dengan aroma teh dan daun mint dingin.',
                    'servings' => [
                        ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                    ],
                    'sizes' => [
                        ['label' => 'Reguler (300 ml)', 'price' => 28000],
                        ['label' => 'Large (400 ml)', 'price' => 34000],
                    ],
                ],
            ],
            [
                'kategori' => 'non-coffee',
                'nama_menu' => 'Blue Citrus Sparkle',
                'slug' => 'blue-citrus-sparkle',
                'deskripsi' => 'Mocktail soda biru dengan perasan jeruk nipis segar dan aroma daun mint dingin.',
                'foto_menu' => 'images/mocktail.jpg',
                'harga' => 32000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Refreshing Mocktail',
                    'flavor_profile' => 'Asam manis segar jeruk nipis dengan sensasi soda berkarbonasi.',
                    'servings' => [
                        ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                    ],
                    'sizes' => [
                        ['label' => 'Reguler (300 ml)', 'price' => 32000],
                        ['label' => 'Large (400 ml)', 'price' => 38000],
                    ],
                ],
            ],
            [
                'kategori' => 'main',
                'nama_menu' => 'Beef Steak Spaghetti Aglio',
                'slug' => 'beef-steak-spaghetti-aglio',
                'deskripsi' => 'Spaghetti tumis bawang putih dan jamur dengan irisan beef steak juicy & rosemary.',
                'foto_menu' => 'images/spaghetti.jpg',
                'harga' => 60000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Chef Choice',
                    'sub_category' => 'Pasta & Western',
                    'flavor_profile' => 'Gurih bawang putih, smoky beef, dengan aroma rosemary.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Reguler Plate', 'price' => 60000],
                        ['label' => 'Large Plate', 'price' => 75000],
                    ],
                ],
            ],
            [
                'kategori' => 'main',
                'nama_menu' => 'Crispy Chicken Katsu Bowl',
                'slug' => 'crispy-chicken-katsu-bowl',
                'deskripsi' => 'Ayam katsu renyah disajikan dengan nasi hangat, tumis sayuran, dan saus wijen.',
                'foto_menu' => 'images/katsu.jpg',
                'harga' => 40000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Best Seller',
                    'sub_category' => 'Rice Bowl',
                    'flavor_profile' => 'Renyah daging ayam katsu dengan saus teriyaki wijen gurih manis.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Reguler Bowl', 'price' => 40000],
                        ['label' => 'Double Katsu', 'price' => 52000],
                    ],
                ],
            ],
            [
                'kategori' => 'pastry',
                'nama_menu' => 'Sea Salt Butter Bread',
                'slug' => 'sea-salt-butter-bread',
                'deskripsi' => 'Roti panggang lembut dengan isian butter gurih meleleh dan taburan sea salt.',
                'foto_menu' => 'images/saltbread.jpg',
                'harga' => 32000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Fresh Baked',
                    'sub_category' => 'Artisan Bakery',
                    'flavor_profile' => 'Lembut empuk dengan rasa butter gurih dan sentuhan sea salt.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => '1 Pcs', 'price' => 18000],
                        ['label' => 'Box Isi 2 Pcs', 'price' => 32000],
                    ],
                ],
            ],
            [
                'kategori' => 'pastry',
                'nama_menu' => 'Choco Almond Croissant',
                'slug' => 'choco-almond-croissant',
                'deskripsi' => 'Croissant berlapis renyah dengan siraman dark chocolate lumer dan almond panggang.',
                'foto_menu' => 'images/croissant.jpg',
                'harga' => 32000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Best Seller',
                    'sub_category' => 'French Pastry',
                    'flavor_profile' => 'Flaky renyah berpadu manis dark chocolate dan gurih almond.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Single (1 Pcs)', 'price' => 32000],
                        ['label' => 'Duo Box (2 Pcs)', 'price' => 60000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Crispy Cheese Potato Ball',
                'slug' => 'crispy-cheese-potato-ball',
                'deskripsi' => 'Bola kentang goreng renyah isi keju lumer, lengkap dengan saus mayo dan sambal.',
                'foto_menu' => 'images/ball.jpg',
                'harga' => 30000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Savory Bites',
                    'flavor_profile' => 'Renyah di luar, lembut kentang dan keju lumer di dalam.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Reguler (6 Pcs)', 'price' => 30000],
                        ['label' => 'Sharing (10 Pcs)', 'price' => 45000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Cinnamon Churros',
                'slug' => 'cinnamon-churros',
                'deskripsi' => 'Churros renyah bertabur gula kayu manis hangat lengkap dengan cocolan dark chocolate.',
                'foto_menu' => 'images/churros.jpg',
                'harga' => 30000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => 'Favorit',
                    'sub_category' => 'Sweet Bites',
                    'flavor_profile' => 'Renyah manis kayu manis berpadu dark chocolate pekat.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Reguler (5 Pcs)', 'price' => 30000],
                        ['label' => 'Sharing (9 Pcs)', 'price' => 48000],
                    ],
                ],
            ],
            [
                'kategori' => 'pastry',
                'nama_menu' => 'Classic Butter Croissant',
                'slug' => 'classic-butter-croissant',
                'deskripsi' => 'Croissant klasik Prancis dengan aroma butter premium, renyah di luar dan lembut.',
                'foto_menu' => 'images/oricroissant.jpg',
                'harga' => 26000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'French Pastry',
                    'flavor_profile' => 'Aroma butter Prancis yang kaya dengan tekstur flaky lembut.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Single (1 Pcs)', 'price' => 26000],
                        ['label' => 'Duo Box (2 Pcs)', 'price' => 48000],
                    ],
                ],
            ],
            [
                'kategori' => 'pastry',
                'nama_menu' => 'Strawberry Cream Shortcake',
                'slug' => 'strawberry-cream-shortcake',
                'deskripsi' => 'Sponge cake lembut berlapis whipped cream ringan dengan potongan stroberi segar.',
                'foto_menu' => 'images/cake.jpg',
                'harga' => 38000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Artisan Cake',
                    'flavor_profile' => 'Manis ringan whipped cream dengan segar asam stroberi.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => '1 Slice', 'price' => 38000],
                        ['label' => '2 Slices', 'price' => 72000],
                    ],
                ],
            ],
            [
                'kategori' => 'pastry',
                'nama_menu' => 'Blueberry Custard Pie',
                'slug' => 'blueberry-custard-pie',
                'deskripsi' => 'Tartlet renyah berisi custard vanila lembut dengan selai blueberry & beri segar.',
                'foto_menu' => 'images/pie.jpg',
                'harga' => 34000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Tart & Pie',
                    'flavor_profile' => 'Kulit pie renyah, custard vanilla lembut, dan blueberry segar.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => '1 Pcs', 'price' => 34000],
                        ['label' => 'Box Isi 2 Pcs', 'price' => 64000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Vanilla Cream Choux',
                'slug' => 'vanilla-cream-choux',
                'deskripsi' => 'Kue sus renyah dengan isian krim custard vanila melimpah dan taburan gula halus.',
                'foto_menu' => 'images/soes.jpg',
                'harga' => 22000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Sweet Bites',
                    'flavor_profile' => 'Kulit sus ringan dengan isian diplomat cream vanilla melimpah.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Single (1 Pcs)', 'price' => 22000],
                        ['label' => 'Box Isi 3 Pcs', 'price' => 60000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Matcha Cherry Macaroon',
                'slug' => 'matcha-cherry-macaroon',
                'deskripsi' => 'Macaroon matcha renyah-lembut berpadu isian selai ceri manis dan krim vanila.',
                'foto_menu' => 'images/macaroon.jpg',
                'harga' => 28000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Sweet Patisserie',
                    'flavor_profile' => 'Matcha earthy berpadu manis-asam selai ceri dan krim susu.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Isi 2 Pcs', 'price' => 28000],
                        ['label' => 'Box Isi 4 Pcs', 'price' => 52000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Assorted Cream Mochi',
                'slug' => 'assorted-cream-mochi',
                'deskripsi' => 'Mochi kenyal aneka rasa: stroberi segar, matcha creamy, kacang merah, dan susu.',
                'foto_menu' => 'images/moci.jpg',
                'harga' => 28000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Japanese Dessert',
                    'flavor_profile' => 'Kenyal lembut dengan isian buah, matcha, kacang merah, dan krim.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Isi 2 Pcs', 'price' => 28000],
                        ['label' => 'Assorted 4 Pcs', 'price' => 52000],
                    ],
                ],
            ],
            [
                'kategori' => 'snack',
                'nama_menu' => 'Caramel Banana Roll',
                'slug' => 'caramel-banana-roll',
                'deskripsi' => 'Pisang gulung karamel renyah dengan siraman saus gula aren dan kacang sangrai.',
                'foto_menu' => 'images/pisang.jpg',
                'harga' => 25000,
                'harga_promo' => null,
                'tampil_beranda' => false,
                'label_menu' => [
                    'badge' => null,
                    'sub_category' => 'Sweet Bites',
                    'flavor_profile' => 'Manis karamel gula aren dengan pisang hangat dan kacang gurih.',
                    'servings' => [],
                    'sizes' => [
                        ['label' => 'Reguler (4 Pcs)', 'price' => 25000],
                        ['label' => 'Large (6 Pcs)', 'price' => 35000],
                    ],
                ],
            ],
        ];

        $menuMap = [];
        foreach ($menuData as $m) {
            $menuMap[$m['slug']] = Menu::query()->updateOrCreate(
                ['slug' => $m['slug']],
                [
                    'id_kategori' => $kategoriMap[$m['kategori']]->id_kategori,
                    'nama_menu' => $m['nama_menu'],
                    'deskripsi' => $m['deskripsi'],
                    'foto_menu' => $m['foto_menu'],
                    'harga' => $m['harga'],
                    'harga_promo' => $m['harga_promo'],
                    'status_tersedia' => true,
                    'tampil_beranda' => $m['tampil_beranda'],
                    'status_persetujuan' => 'disetujui',
                    'id_pengaju' => $adminId,
                    'label_menu' => $m['label_menu'],
                    'versi' => 1,
                ]
            );
        }

        // 8. 2 Paket Menu Combo (sesuai katalog Frontend)
        $paketFreshFocus = PaketMenu::query()->updateOrCreate(
            ['slug' => 'fresh-focus-combo'],
            [
                'id_kategori' => $kategoriMap['paket']->id_kategori,
                'nama_paket' => 'Fresh Focus Combo',
                'deskripsi' => 'Paket hemat berisi Crispy Cheese Potato Ball renyah + Blue Citrus Sparkle dingin menyegarkan.',
                'foto_paket' => 'images/sandwich.jpg',
                'harga' => 55000,
                'harga_promo' => 50000,
                'status_tersedia' => true,
                'tampil_beranda' => true,
                'status_persetujuan' => 'disetujui',
                'id_pengaju' => $adminId,
                'versi' => 1,
            ]
        );

        DetailPaketMenu::query()->updateOrCreate(
            [
                'id_paket_menu' => $paketFreshFocus->id_paket_menu,
                'id_menu' => $menuMap['crispy-cheese-potato-ball']->id_menu,
            ],
            ['jumlah' => 1]
        );

        DetailPaketMenu::query()->updateOrCreate(
            [
                'id_paket_menu' => $paketFreshFocus->id_paket_menu,
                'id_menu' => $menuMap['blue-citrus-sparkle']->id_menu,
            ],
            ['jumlah' => 1]
        );

        $paketLunchBreak = PaketMenu::query()->updateOrCreate(
            ['slug' => 'lunch-break-fuel'],
            [
                'id_kategori' => $kategoriMap['paket']->id_kategori,
                'nama_paket' => 'Lunch Break Fuel',
                'deskripsi' => 'Paket makan siang lengkap berisi Crispy Chicken Katsu Bowl hangat + Lychee Mint Iced Tea dingin.',
                'foto_paket' => 'images/nasgor.jpg',
                'harga' => 60000,
                'harga_promo' => 55000,
                'status_tersedia' => true,
                'tampil_beranda' => true,
                'status_persetujuan' => 'disetujui',
                'id_pengaju' => $adminId,
                'versi' => 1,
            ]
        );

        DetailPaketMenu::query()->updateOrCreate(
            [
                'id_paket_menu' => $paketLunchBreak->id_paket_menu,
                'id_menu' => $menuMap['crispy-chicken-katsu-bowl']->id_menu,
            ],
            ['jumlah' => 1]
        );

        DetailPaketMenu::query()->updateOrCreate(
            [
                'id_paket_menu' => $paketLunchBreak->id_paket_menu,
                'id_menu' => $menuMap['lychee-mint-iced-tea']->id_menu,
            ],
            ['jumlah' => 1]
        );

        // 9. Menu Bonus Bawaan Ruangan
        MenuBonusRuangan::query()->updateOrCreate(
            [
                'id_ruangan' => $seededRuangan['shared-spot']->id_ruangan,
                'id_menu' => $menuMap['iced-pangrango-americano']->id_menu,
            ],
            ['jumlah_bonus' => 1, 'status_aktif' => true]
        );

        MenuBonusRuangan::query()->updateOrCreate(
            [
                'id_ruangan' => $seededRuangan['private-space']->id_ruangan,
                'id_menu' => $menuMap['butterscotch-sea-salt-latte']->id_menu,
            ],
            ['jumlah_bonus' => 4, 'status_aktif' => true]
        );

        // 10. FAQ Demo
        $faqs = [
            [
                'nama_faq' => 'Bagaimana cara memesan ruang coworking di Pangrango Space?',
                'deskripsi' => 'Daftar atau masuk ke akun Anda, pilih ruang Private atau Shared, tentukan tanggal serta jam kunjungan (1–8 jam), pilih kursi (untuk Shared), lalu selesaikan pembayaran secara aman melalui Midtrans.',
                'urutan' => 1,
            ],
            [
                'nama_faq' => 'Berapa lama batas waktu pembayaran setelah checkout?',
                'deskripsi' => 'Kursi dan jadwal yang Anda pilih akan ditahan otomatis selama 15 menit. Jika pembayaran belum diselesaikan melewati batas waktu tersebut, slot akan dilepas kembali secara otomatis.',
                'urutan' => 2,
            ],
            [
                'nama_faq' => 'Apakah saya bisa menjadwal ulang (reschedule) pemesanan?',
                'deskripsi' => 'Ya, pemesanan berstatus terkonfirmasi dapat dijadwal ulang maksimal 2 kali selambat-lambatnya H-1 (24 jam sebelum waktu mulai) untuk ruangan dan durasi yang sama.',
                'urutan' => 3,
            ],
            [
                'nama_faq' => 'Bagaimana kebijakan pembatalan dan refund?',
                'deskripsi' => 'Pengajuan refund mandiri tersedia bagi transaksi terkonfirmasi yang belum pernah di-reschedule, maksimal H-1 (24 jam sebelum mulai), dengan potongan biaya administrasi 10% (0% bila dibatalkan oleh pihak kafe).',
                'urutan' => 4,
            ],
            [
                'nama_faq' => 'Bagaimana cara mendapatkan dan menukarkan poin loyalitas?',
                'deskripsi' => 'Setiap transaksi online yang selesai akan menghasilkan 1 poin per Rp10.000 nilai bayar bersih. Poin bernilai Rp100 per poin, dapat ditukar mulai 10 poin hingga potongan maksimal 30% subtotal.',
                'urutan' => 5,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->updateOrCreate(
                ['nama_faq' => $faq['nama_faq']],
                [
                    'deskripsi' => $faq['deskripsi'],
                    'urutan' => $faq['urutan'],
                    'status_aktif' => true,
                ]
            );
        }

        // 11. Default Matriks Hak Akses per Peran (CRUDA) di pengaturan_sistem
        RolePermissionService::ensureSeeded();
    }
}
