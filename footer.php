    </main>

    <!-- Footer -->
    <footer class="bg-slate-950 border-t border-slate-900/80 text-slate-400">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Brand section -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2.5 gradient-btn text-white rounded-xl shadow-lg shadow-cyan-500/10">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                            </svg>
                        </div>
                        <span class="text-xl font-black tracking-tight gradient-text">CleanWave</span>
                    </div>
                    <p class="text-xs leading-relaxed text-slate-500">Layanan jasa cuci laundry online terpercaya dengan pengerjaan cepat, bersih, wangi, dan transparan.</p>
                </div>
                
                <!-- Quick links -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 font-mono">Navigasi</h3>
                    <ul class="space-y-2 text-xs">
                        <li><a href="index.php" class="hover:text-cyan-400 transition-colors">Home</a></li>
                        <li><a href="catalog.php" class="hover:text-cyan-400 transition-colors">Katalog Layanan</a></li>
                        <li><a href="cart.php" class="hover:text-cyan-400 transition-colors">Keranjang</a></li>
                        <li><a href="track.php" class="hover:text-cyan-400 transition-colors">Lacak Pesanan</a></li>
                    </ul>
                </div>

                <!-- Operational hours -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 font-mono">Jam Operasional</h3>
                    <ul class="space-y-2 text-xs">
                        <li>Senin - Sabtu: 08:00 - 20:00 WIB</li>
                        <li>Minggu: 09:00 - 17:00 WIB</li>
                        <li class="text-[10px] text-cyan-400 mt-2 font-mono uppercase tracking-wider">Libur Nasional Tutup</li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div>
                    <h3 class="text-xs font-bold text-white uppercase tracking-wider mb-4 font-mono">Kontak Kami</h3>
                    <ul class="space-y-2 text-xs">
                        <li class="flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2050/svg" class="h-4 w-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span class="font-mono">+62 812-3456-7890</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-cyan-400 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="leading-relaxed">Jl. Raya Laundry No. 123, Bandung, Jawa Barat</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-12 pt-8 border-t border-slate-900/60 text-center text-[10px] text-slate-650 font-mono tracking-wider">
                <p>&copy; <?= date('Y') ?> CLEANWAVE CENTRAL NETWORK. ALL RIGHTS RESERVED.</p>
            </div>
        </div>
    </footer>

</body>
</html>
