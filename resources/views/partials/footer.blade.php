<footer class="bg-[#1A3C0E] text-white pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-12 border-b border-white/20">
            {{-- Kolom 1: Brand --}}
            <div class="reveal md:col-span-5" data-delay="0">
                <div class="flex items-center gap-3">
                    <img
                        src="{{ asset('images/logo-light.png') }}"
                        alt="Pangrango Space Logo"
                        class="w-11 h-11 object-contain"
                    >
                    <div class="leading-tight">
                        <span class="block font-bold text-lg">Pangrango Space</span>
                        <span class="block text-xs text-slate-200">Coffee &amp; Work</span>
                    </div>
                </div>
                <p class="mt-4 text-sm text-slate-200/90 leading-relaxed max-w-sm">
                    Coworking &amp; Coffee di kaki Gunung Pangrango. Tempat untuk fokus,
                    bertemu, dan tumbuh dengan kopi yang baik.
                </p>
            </div>

            {{-- Kolom 2: Navigasi --}}
            <div class="reveal md:col-span-3" data-delay="80">
                <h3 class="text-xs font-bold tracking-wider uppercase text-white mb-4">NAVIGASI</h3>
                <ul class="space-y-2.5 text-sm text-slate-200">
                    <li><a href="{{ route('about') }}" class="hover:text-[#94DD22] transition-colors">&bull; About</a></li>
                    <li><a href="{{ route('menu') }}" class="hover:text-[#94DD22] transition-colors">&bull; Menu</a></li>
                    <li><a href="{{ route('coworking') }}" class="hover:text-[#94DD22] transition-colors">&bull; Coworking</a></li>
                    <li><a href="{{ route('faq') }}" class="hover:text-[#94DD22] transition-colors">&bull; FAQ</a></li>
                    <li><a href="{{ route('terms') }}" class="hover:text-[#94DD22] transition-colors">&bull; Syarat &amp; Ketentuan</a></li>
                </ul>
            </div>

            {{-- Kolom 3: Kontak & Jam Operasional --}}
            <div class="reveal md:col-span-4" data-delay="160">
                <h3 class="text-xs font-bold tracking-wider uppercase text-white mb-4">KONTAK</h3>
                <ul class="space-y-3 text-xs sm:text-sm text-slate-200">
                    <li class="flex items-start gap-2.5">
                        <iconify-icon icon="lucide:map-pin" width="16" height="16" class="text-[#94E214] shrink-0 mt-0.5"></iconify-icon>
                        <span>
                            Graha Kartika Pratama Blok F2 Nomor 11 Kelurahan Bojong Baru Kecamatan Bojong Gede Kabupaten Bogor Jawa Barat
                        </span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <iconify-icon icon="lucide:phone" width="16" height="16" class="text-[#94E214] shrink-0"></iconify-icon>
                        <a href="tel:089518829438" class="hover:text-[#94E214] transition-colors">0895-1882-9438</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <iconify-icon icon="lucide:mail" width="16" height="16" class="text-[#94E214] shrink-0"></iconify-icon>
                        <a href="mailto:PangrangoSpace@gmail.com" class="hover:text-[#94E214] transition-colors">PangrangoSpace@gmail.com</a>
                    </li>
                </ul>

                <div class="mt-5 rounded-xl bg-white/20 backdrop-blur-sm px-4 py-3 text-xs sm:text-sm space-y-1.5">
                    <div class="flex justify-between">
                        <span>Senin - Jumat</span>
                        <span class="font-semibold">08.00 - 21.00</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Sabtu - Minggu</span>
                        <span class="font-semibold">08.00 - 21.00</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-300">
            <p>&copy; 2026 PangrangoSpace</p>
            <p>Kopi spesialti &bull; Ruang Produktif &bull; Komunitas</p>
        </div>
    </div>
</footer>