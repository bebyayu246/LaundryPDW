<?php
require_once 'header.php';

// Fetch latest 3 reviews dynamically from database
$reviews = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, o.customer_name, o.speed 
        FROM reviews r 
        JOIN orders o ON r.order_id = o.id 
        ORDER BY r.created_at DESC 
        LIMIT 3
    ");
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
    // Fail silently
}
?>

<!-- Hero Section -->
<section class="relative overflow-hidden py-20 lg:py-28">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            
            <!-- Hero Left -->
            <div class="space-y-8 text-center lg:text-left">
                <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-bold bg-cyan-950/60 text-cyan-400 border border-cyan-500/20">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-cyan-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-cyan-500"></span>
                    </span>
                    Sistem Pemesanan Laundry Masa Depan
                </span>
                
                <h1 class="text-4xl sm:text-5xl md:text-6xl font-black tracking-tight leading-tight text-white">
                    Laundry Premium <br>
                    <span class="gradient-text">Tanpa Ribet & Transparan</span>
                </h1>
                
                <p class="text-slate-400 text-lg max-w-xl mx-auto lg:mx-0 leading-relaxed">
                    Tidak perlu tebak-tebak berat baju Anda. Pesan online sekarang, kurir kami jemput, ditimbang transparan di toko, lalu pantau statusnya langsung lewat HP Anda.
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    <a href="catalog.php" class="inline-flex items-center justify-center px-8 py-4 rounded-2xl font-bold text-white gradient-btn shadow-lg">
                        Mulai Pesan Sekarang
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                    <a href="#lacak" class="inline-flex items-center justify-center px-8 py-4 rounded-2xl font-bold text-slate-400 hover:text-white border border-slate-850 hover:bg-slate-900/40 transition-all duration-200">
                        Lacak Cucian Saya
                    </a>
                </div>
            </div>
            
            <!-- Hero Right: Interactive CSS Washing Machine -->
            <div class="flex justify-center relative">
                <!-- Background ambient glow behind machine -->
                <div class="absolute w-72 h-72 rounded-full bg-cyan-500/10 blur-3xl top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
                
                <div class="w-72 h-96 bg-slate-900/60 border border-slate-800/80 rounded-3xl p-6 relative flex flex-col justify-between items-center shadow-2xl backdrop-blur-xl group hover:border-cyan-500/40 transition-all duration-300">
                    <!-- Machine Top controls -->
                    <div class="w-full flex justify-between items-center pb-4 border-b border-slate-850">
                        <!-- Dial knob -->
                        <div class="w-8 h-8 rounded-full border-2 border-slate-700 bg-slate-800 flex items-center justify-center">
                            <div class="w-1.5 h-3 bg-cyan-400 rounded-full rotate-45"></div>
                        </div>
                        <!-- LED Display -->
                        <div class="px-3 py-1 bg-slate-950 rounded-md border border-slate-800/50">
                            <span class="text-xs font-bold text-cyan-400 tracking-widest neon-text-cyan">00:30</span>
                        </div>
                    </div>
                    
                    <!-- Glass door drum container -->
                    <div class="w-56 h-56 rounded-full border-8 border-slate-800 bg-slate-950 flex items-center justify-center overflow-hidden relative shadow-inner shadow-black">
                        <!-- Washing bubbles / water -->
                        <div class="w-full h-1/2 bg-cyan-500/20 absolute bottom-0 left-0 rounded-b-full animate-pulse blur-xs"></div>
                        
                        <!-- Rotating drum graphic -->
                        <div class="w-40 h-40 border-4 border-dashed border-cyan-400/30 rounded-full animate-spin-slow flex items-center justify-center">
                            <div class="w-24 h-24 border-2 border-dashed border-indigo-400/20 rounded-full"></div>
                        </div>
                        
                        <!-- Floating clothes SVG mock -->
                        <div class="absolute text-3xl animate-bounce">👕</div>
                    </div>
                    
                    <!-- Status Label -->
                    <div class="text-center">
                        <p class="text-xs font-semibold text-slate-400">Status Pencucian Gerai</p>
                        <p class="text-sm font-bold text-cyan-400 mt-1 neon-text-cyan">Sedang Berputar (Wash)</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Tracking Section (Pencarian Pesanan 6c) -->
<section id="lacak" class="py-20 relative">
    <div class="max-w-4xl mx-auto px-4 text-center relative z-10">
        <span class="text-cyan-400 font-bold text-xs uppercase tracking-widest">Holographic Tracker</span>
        <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-2 mb-4">Cari & Lacak Nota Cucian</h2>
        <p class="text-slate-400 max-w-xl mx-auto mb-10 text-sm leading-relaxed">
            Gunakan Nomor WhatsApp Anda atau kode nota unik (LND-XXXXX) untuk melacak berat riil timbangan toko dan status pengerjaan secara berkala.
        </p>

        <!-- Tracking Form - Holographic Glass -->
        <form action="track.php" method="GET" class="p-3 bg-slate-900/35 backdrop-blur-md border border-slate-850 rounded-3xl flex flex-col sm:flex-row gap-3 shadow-2xl max-w-2xl mx-auto">
            <div class="flex-grow flex items-center px-4 bg-slate-950/60 rounded-2xl border border-slate-850/50 focus-within:border-cyan-500/50 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="text" name="search" required placeholder="ID Pesanan (LND-ABC12) / WhatsApp Anda" class="w-full py-4 px-3 text-slate-200 placeholder-slate-600 bg-transparent border-none focus:outline-none focus:ring-0 text-sm">
            </div>
            <button type="submit" class="px-8 py-4 gradient-btn text-white font-bold rounded-2xl shadow-lg">
                Mulai Lacak
            </button>
        </form>
    </div>
</section>

<!-- Benefits / Features Section -->
<section class="py-20 border-t border-slate-900 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="text-center max-w-3xl mx-auto mb-16">
            <span class="text-cyan-400 font-bold text-xs uppercase tracking-widest">Fitur Unggulan</span>
            <h2 class="text-3xl sm:text-4xl font-extrabold text-white mt-2">Didesain Untuk Transparansi Penuh</h2>
            <p class="text-slate-400 mt-4 text-sm sm:text-base">Mewujudkan kepuasan mencuci pakaian dengan sistem tercanggih.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- Feature 1 -->
            <div class="cyber-glass p-8 rounded-3xl shadow-lg relative overflow-hidden group hover:border-cyan-500/30 transition-all duration-300">
                <div class="w-12 h-12 rounded-2xl bg-cyan-950/60 border border-cyan-800/40 text-cyan-400 flex items-center justify-center font-bold text-xl mb-6">🛒</div>
                <h3 class="text-lg font-bold text-white mb-2">Keranjang Digital</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Pilih paket kiloan dan satuan secara bersamaan. Hitung perkiraan tagihan awal Anda secara akurat saat checkout.
                </p>
            </div>
            
            <!-- Feature 2 -->
            <div class="cyber-glass p-8 rounded-3xl shadow-lg relative overflow-hidden group hover:border-indigo-500/30 transition-all duration-300">
                <div class="w-12 h-12 rounded-2xl bg-indigo-950/60 border border-indigo-800/40 text-indigo-400 flex items-center justify-center font-bold text-xl mb-6">⚖️</div>
                <h3 class="text-lg font-bold text-white mb-2">Timbangan Terverifikasi</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Baju ditimbang di gerai. Berat asli riil diupdate admin di sistem, sehingga Anda hanya membayar sesuai timbangan asli.
                </p>
            </div>
            
            <!-- Feature 3 -->
            <div class="cyber-glass p-8 rounded-3xl shadow-lg relative overflow-hidden group hover:border-purple-500/30 transition-all duration-300">
                <div class="w-12 h-12 rounded-2xl bg-purple-950/60 border border-purple-800/40 text-purple-400 flex items-center justify-center font-bold text-xl mb-6">🌸</div>
                <h3 class="text-lg font-bold text-white mb-2">Parfum Premium</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Pilih wewangian favorit (Lavender, Sakura, Vanilla) di sistem untuk memberikan kesegaran maksimal pada pakaian Anda.
                </p>
            </div>
            
            <!-- Feature 4 -->
            <div class="cyber-glass p-8 rounded-3xl shadow-lg relative overflow-hidden group hover:border-cyan-500/30 transition-all duration-300">
                <div class="w-12 h-12 rounded-2xl bg-cyan-950/60 border border-cyan-800/40 text-cyan-400 flex items-center justify-center font-bold text-xl mb-6">⚡</div>
                <h3 class="text-lg font-bold text-white mb-2">Pilihan Ekspres</h3>
                <p class="text-slate-400 text-sm leading-relaxed">
                    Cucian mendesak dapat diselesaikan dalam waktu di bawah 24 jam dengan memilih layanan Express kecepatan kilat.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-20 border-t border-slate-900 relative">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="text-center max-w-3xl mx-auto mb-16">
            <span class="text-cyan-400 font-bold text-xs uppercase tracking-widest">Ulasan Pelanggan</span>
            <h2 class="text-3xl font-extrabold text-white mt-2">Kepuasan Bintang Lima</h2>
            <p class="text-slate-400 mt-4 text-sm">Feedback jujur dari para pelanggan yang sudah menikmati layanan kami.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php if (!empty($reviews)): ?>
                <?php foreach ($reviews as $rev): ?>
                    <div class="cyber-glass p-8 rounded-3xl shadow-lg flex flex-col justify-between hover:border-slate-700 transition-colors duration-300">
                        <div class="space-y-4">
                            <div class="flex text-amber-400 gap-1">
                                <?php for ($i = 0; $i < 5; $i++): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 <?= $i < $rev['rating'] ? 'fill-current text-amber-400' : 'text-slate-800' ?>" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                <?php endfor; ?>
                            </div>
                            <p class="text-slate-300 text-sm italic leading-relaxed">
                                "<?= sanitize($rev['review_text']) ?>"
                            </p>
                        </div>
                        <div class="flex items-center gap-3 border-t border-slate-850 pt-4 mt-6">
                            <div class="w-10 h-10 bg-cyan-950 border border-cyan-800/40 text-cyan-400 rounded-full flex items-center justify-center font-bold text-sm">
                                <?= strtoupper(substr($rev['customer_name'], 0, 2)) ?>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white"><?= sanitize($rev['customer_name']) ?></h4>
                                <span class="text-xs text-slate-500">Order: <?= $rev['order_id'] ?> (<?= ucfirst($rev['speed']) ?>)</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Mockup Reviews -->
                <div class="cyber-glass p-8 rounded-3xl shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex text-amber-400 gap-1 mb-4">★ ★ ★ ★ ★</div>
                        <p class="text-slate-300 text-sm italic leading-relaxed">
                            "Sistem timbangan riilnya sangat keren! Baju saya ditimbang langsung di gerai dan tagihan akhirnya pas tanpa biaya siluman."
                        </p>
                    </div>
                    <div class="flex items-center gap-3 border-t border-slate-850 pt-4 mt-6">
                        <div class="w-10 h-10 bg-cyan-950 border border-cyan-800/40 text-cyan-400 rounded-full flex items-center justify-center font-bold text-sm">
                            AN
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Andini Novita</h4>
                            <span class="text-xs text-slate-500">Pelanggan Kiloan</span>
                        </div>
                    </div>
                </div>

                <div class="cyber-glass p-8 rounded-3xl shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex text-amber-400 gap-1 mb-4">★ ★ ★ ★ ★</div>
                        <p class="text-slate-300 text-sm italic leading-relaxed">
                            "Luar biasa wangi Sakura premium-nya! Selain itu pengerjaan Express-nya selesai tepat waktu dalam 12 jam."
                        </p>
                    </div>
                    <div class="flex items-center gap-3 border-t border-slate-850 pt-4 mt-6">
                        <div class="w-10 h-10 bg-indigo-950 border border-indigo-800/40 text-indigo-400 rounded-full flex items-center justify-center font-bold text-sm">
                            BP
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Budi Prasetyo</h4>
                            <span class="text-xs text-slate-500">Pelanggan Express</span>
                        </div>
                    </div>
                </div>

                <div class="cyber-glass p-8 rounded-3xl shadow-lg flex flex-col justify-between">
                    <div>
                        <div class="flex text-amber-400 gap-1 mb-4">★ ★ ★ ★ ★</div>
                        <p class="text-slate-300 text-sm italic leading-relaxed">
                            "Melacak status baju dari mencuci sampai disetrika lewat halaman tracking sangat membantu ketenangan pikiran."
                        </p>
                    </div>
                    <div class="flex items-center gap-3 border-t border-slate-850 pt-4 mt-6">
                        <div class="w-10 h-10 bg-purple-950 border border-purple-800/40 text-purple-400 rounded-full flex items-center justify-center font-bold text-sm">
                            RL
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-white">Riana L.</h4>
                            <span class="text-xs text-slate-500">Pelanggan Satuan</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
require_once 'footer.php';
?>
