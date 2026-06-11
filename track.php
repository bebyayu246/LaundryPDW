<?php
require_once 'config.php';

$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$selected_order = null;
$orders_list = [];
$already_reviewed = false;

// Handle Receipt Upload on tracking page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_receipt') {
    $order_id = sanitize(filter_input(INPUT_POST, 'order_id', FILTER_DEFAULT));
    
    if ($order_id) {
        $receipt_filename = null;
        if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['payment_receipt']['tmp_name'];
            $file_name = $_FILES['payment_receipt']['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_exts = ['jpg', 'jpeg', 'png'];
            if (in_array($file_ext, $allowed_exts)) {
                if (!is_dir('uploads')) {
                    mkdir('uploads', 0777, true);
                }
                
                $receipt_filename = time() . '_' . md5(uniqid()) . '.' . $file_ext;
                $target_path = 'uploads/' . $receipt_filename;
                
                if (move_uploaded_file($file_tmp, $target_path)) {
                    try {
                        $stmt = $pdo->prepare("UPDATE orders SET payment_receipt = ?, payment_status = 'pending' WHERE id = ?");
                        $stmt->execute([$receipt_filename, $order_id]);
                        set_flash_message('success', 'Bukti transfer berhasil diunggah! Menunggu verifikasi admin.');
                    } catch (PDOException $e) {
                        set_flash_message('error', 'Gagal memperbarui data pembayaran: ' . $e->getMessage());
                    }
                } else {
                    set_flash_message('error', 'Gagal menyimpan file bukti transfer.');
                }
            } else {
                set_flash_message('error', 'Format file tidak valid. Hanya JPG, JPEG, dan PNG.');
            }
        } else {
            set_flash_message('error', 'Silakan pilih file bukti transfer.');
        }
    }
    header("Location: track.php?search=" . $order_id);
    exit;
}

// Handle Review Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    $order_id = sanitize(filter_input(INPUT_POST, 'order_id', FILTER_DEFAULT));
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $review_text = sanitize(filter_input(INPUT_POST, 'review_text', FILTER_DEFAULT));

    if ($order_id && $rating && $rating >= 1 && $rating <= 5) {
        try {
            $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $ord = $stmt->fetch();
            
            if ($ord && ($ord['status'] === 'Selesai & Siap Diambil' || $ord['status'] === 'Sudah Diambil')) {
                $stmt_rev = $pdo->prepare("SELECT id FROM reviews WHERE order_id = ?");
                $stmt_rev->execute([$order_id]);
                if ($stmt_rev->fetch()) {
                    set_flash_message('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
                } else {
                    $stmt_ins = $pdo->prepare("INSERT INTO reviews (order_id, rating, review_text) VALUES (?, ?, ?)");
                    $stmt_ins->execute([$order_id, $rating, $review_text]);
                    set_flash_message('success', 'Terima kasih atas ulasan Anda!');
                }
            } else {
                set_flash_message('error', 'Anda hanya dapat memberikan ulasan setelah cucian selesai.');
            }
        } catch (PDOException $e) {
            set_flash_message('error', 'Gagal mengirim ulasan: ' . $e->getMessage());
        }
    } else {
        set_flash_message('error', 'Harap isi rating bintang Anda.');
    }
    header("Location: track.php?search=" . $order_id);
    exit;
}

require_once 'header.php';

if (!empty($search_query)) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM orders 
            WHERE id = ? OR customer_whatsapp = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$search_query, $search_query]);
        $results = $stmt->fetchAll();
        
        if (count($results) === 1) {
            $selected_order = $results[0];
        } elseif (count($results) > 1) {
            $orders_list = $results;
        } else {
            set_flash_message('error', 'Pesanan tidak ditemukan. Periksa kembali ID Pesanan / WhatsApp Anda.');
        }
    } catch (PDOException $e) {
        die("Search query error: " . $e->getMessage());
    }
}

$order_items = [];
if ($selected_order) {
    try {
        $stmt = $pdo->prepare("
            SELECT oi.*, s.name, s.unit 
            FROM order_items oi
            JOIN services s ON oi.service_id = s.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$selected_order['id']]);
        $order_items = $stmt->fetchAll();
        
        $stmt_rev = $pdo->prepare("SELECT * FROM reviews WHERE order_id = ?");
        $stmt_rev->execute([$selected_order['id']]);
        $already_reviewed = $stmt_rev->fetch() ? true : false;
        
    } catch (PDOException $e) {
        die("Error fetching order details: " . $e->getMessage());
    }
}
?>

<!-- Header -->
<section class="relative overflow-hidden py-12 border-b border-slate-900 bg-slate-950/20">
    <div class="max-w-7xl mx-auto px-4 relative z-10">
        <h1 class="text-3xl font-black text-white tracking-tight">Lacak Cucian</h1>
        <p class="text-slate-400 mt-2 text-xs">Pantau berat riil timbangan toko dan status cucian secara real-time.</p>
    </div>
</section>

<!-- Search Area -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 relative z-10">
    
    <!-- Float Search form -->
    <div class="cyber-glass p-6 rounded-3xl max-w-xl mx-auto mb-12">
        <form action="track.php" method="GET" class="flex gap-3">
            <input type="text" name="search" value="<?= sanitize($search_query) ?>" placeholder="Masukkan ID Pesanan (LND-XXXXX) / WhatsApp" required class="flex-grow px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl focus:border-cyan-500/50 outline-none text-slate-200 text-xs">
            <button type="submit" class="px-6 py-3 gradient-btn text-white font-bold text-xs rounded-xl shadow-md">Cari</button>
        </form>
    </div>

    <!-- 1. Multiple Matches Selection List -->
    <?php if (!empty($orders_list)): ?>
        <div class="max-w-3xl mx-auto cyber-glass rounded-3xl p-8 space-y-6">
            <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">
                Daftar Pesanan Ditemukan (<?= count($orders_list) ?>)
            </h2>
            <p class="text-[11px] text-slate-500">Menampilkan pesanan terdaftar dengan WhatsApp <strong><?= sanitize($search_query) ?></strong>:</p>
            <div class="divide-y divide-slate-900">
                <?php foreach ($orders_list as $ord): ?>
                    <div class="py-4 flex justify-between items-center">
                        <div>
                            <span class="font-bold text-white"><?= $ord['id'] ?></span>
                            <span class="text-[10px] text-slate-500 block mt-0.5">Tanggal: <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?></span>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="px-2.5 py-0.5 rounded text-[10px] font-bold <?php
                                if ($ord['status'] === 'Antrean') echo 'bg-slate-900 text-slate-400 border border-slate-800';
                                elseif ($ord['status'] === 'Sedang Dicuci') echo 'bg-blue-950 text-blue-400 border border-blue-900';
                                elseif ($ord['status'] === 'Dijemur') echo 'bg-purple-950 text-purple-400 border border-purple-900';
                                elseif ($ord['status'] === 'Selesai & Siap Diambil') echo 'bg-emerald-950 text-emerald-400 border border-emerald-900';
                                else echo 'bg-slate-900 text-slate-400';
                            ?>"><?= $ord['status'] ?></span>
                            
                            <a href="track.php?search=<?= $ord['id'] ?>" class="px-4 py-2 bg-slate-950 hover:bg-slate-900 text-cyan-400 border border-slate-850 hover:border-cyan-500/40 font-bold text-xs rounded-xl transition-all">
                                Pilih
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. Single Order Display -->
    <?php if ($selected_order): ?>
        <?php
            $statuses = ['Antrean', 'Sedang Dicuci', 'Dijemur', 'Selesai & Siap Diambil', 'Sudah Diambil'];
            $current_status_index = array_search($selected_order['status'], $statuses);
            if ($current_status_index === false) $current_status_index = 0;
        ?>

        <!-- Stepper (Pelacakan Progres 6a) -->
        <div class="max-w-5xl mx-auto cyber-glass rounded-3xl p-8 mb-12">
            <h2 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest text-center mb-8">Holographic Progress Stepper</h2>
            
            <!-- Horizontal Stepper for Desktop -->
            <div class="hidden md:flex justify-between items-center relative">
                <!-- Connective Line background -->
                <div class="absolute left-6 right-6 top-1/2 -translate-y-1/2 h-[2px] bg-slate-900 -z-1"></div>
                <!-- Connective Line Active filler -->
                <div class="absolute left-6 top-1/2 -translate-y-1/2 h-[2px] bg-cyan-400 shadow-md shadow-cyan-500 transition-all duration-500 -z-1" style="width: <?= ($current_status_index / 4) * 96 ?>%;"></div>

                <?php foreach ($statuses as $index => $stat): ?>
                    <div class="flex flex-col items-center relative z-10 w-1/5 text-center">
                        <?php if ($index < $current_status_index): ?>
                            <!-- Completed Step -->
                            <div class="w-10 h-10 rounded-full bg-emerald-950/80 border-2 border-emerald-500 text-emerald-400 flex items-center justify-center font-bold shadow-md shadow-emerald-500/20 text-xs">✓</div>
                        <?php elseif ($index === $current_status_index): ?>
                            <!-- Active Step -->
                            <div class="w-10 h-10 rounded-full gradient-btn border-2 border-cyan-400 text-white flex items-center justify-center font-bold shadow-lg shadow-cyan-500/30 text-xs animate-pulse">🔄</div>
                        <?php else: ?>
                            <!-- Pending Step -->
                            <div class="w-10 h-10 rounded-full bg-slate-950 border border-slate-900 text-slate-600 flex items-center justify-center font-bold text-xs"><?= $index + 1 ?></div>
                        <?php endif; ?>
                        <span class="text-[10px] font-bold mt-3 <?= ($index <= $current_status_index) ? 'text-white' : 'text-slate-650' ?>"><?= $stat ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Vertical Stepper for Mobile -->
            <div class="md:hidden space-y-6">
                <?php foreach ($statuses as $index => $stat): ?>
                    <div class="flex items-center gap-4">
                        <?php if ($index < $current_status_index): ?>
                            <div class="w-8 h-8 rounded-full bg-emerald-950 border border-emerald-500 text-emerald-400 flex items-center justify-center font-bold text-xs">✓</div>
                        <?php elseif ($index === $current_status_index): ?>
                            <div class="w-8 h-8 rounded-full gradient-btn text-white flex items-center justify-center font-bold text-xs animate-bounce">🔄</div>
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full bg-slate-950 border border-slate-900 text-slate-600 flex items-center justify-center font-bold text-xs"><?= $index + 1 ?></div>
                        <?php endif; ?>
                        <span class="text-xs font-bold <?= ($index <= $current_status_index) ? 'text-white' : 'text-slate-600' ?>"><?= $stat ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-12 items-start">
            <!-- Details & Items -->
            <div class="lg:col-span-2 space-y-8">
                <!-- 1. Order Detail Info -->
                <div class="cyber-glass rounded-3xl p-8 space-y-6">
                    <div class="flex justify-between items-center border-b border-slate-900 pb-4">
                        <h2 class="text-base font-bold text-white tracking-tight">Nota Transaksi</h2>
                        <span class="text-xs font-bold px-3 py-1 bg-slate-950 text-cyan-400 border border-slate-900 rounded-md">ID: <?= $selected_order['id'] ?></span>
                    </div>

                    <div class="grid grid-cols-2 gap-y-4 text-xs">
                        <span class="text-slate-500">Nama Pelanggan</span>
                        <span class="font-bold text-slate-200 text-right"><?= sanitize($selected_order['customer_name']) ?></span>

                        <span class="text-slate-500">Nomor WhatsApp</span>
                        <span class="font-bold text-slate-200 text-right"><?= sanitize($selected_order['customer_whatsapp']) ?></span>

                        <span class="text-slate-500">Pilihan Parfum</span>
                        <span class="font-bold text-slate-200 text-right"><?= sanitize($selected_order['perfume']) ?></span>

                        <span class="text-slate-500">Tingkat Kecepatan</span>
                        <span class="font-bold text-slate-200 text-right capitalize"><?= sanitize($selected_order['speed']) ?></span>

                        <span class="text-slate-500">Tanggal Masuk</span>
                        <span class="font-bold text-slate-200 text-right"><?= date('d M Y, H:i', strtotime($selected_order['created_at'])) ?></span>
                    </div>
                </div>

                <!-- 2. Items Table -->
                <div class="cyber-glass rounded-3xl p-8 space-y-6">
                    <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">Rincian Cucian</h2>
                    <div class="divide-y divide-slate-900">
                        <?php foreach ($order_items as $item): ?>
                            <div class="py-4 flex justify-between items-center">
                                <div>
                                    <h4 class="font-bold text-slate-250 text-sm"><?= sanitize($item['name']) ?></h4>
                                    <p class="text-[10px] text-slate-500 mt-0.5">Tarif: <?= format_rupiah($item['price_at_order']) ?> / <?= $item['unit'] ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-white text-sm"><?= $item['qty'] ?> <?= $item['unit'] ?></p>
                                    <p class="text-[10px] text-slate-500 font-semibold mt-0.5"><?= format_rupiah($item['qty'] * $item['price_at_order']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 3. Review Form -->
                <?php if ($selected_order['status'] === 'Selesai & Siap Diambil' || $selected_order['status'] === 'Sudah Diambil'): ?>
                    <?php if (!$already_reviewed): ?>
                        <div class="cyber-glass rounded-3xl p-8 space-y-6">
                            <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">
                                Berikan Ulasan Kebersihan
                            </h2>
                            <p class="text-xs text-slate-450 leading-relaxed">
                                Pakaian Anda telah selesai! Silakan berikan penilaian tingkat kepuasan Anda untuk membantu meningkatkan pelayanan kami.
                            </p>
                            
                            <form action="track.php" method="POST" class="space-y-6">
                                <input type="hidden" name="action" value="submit_review">
                                <input type="hidden" name="order_id" value="<?= $selected_order['id'] ?>">
                                
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Rating Kepuasan</label>
                                    <div class="flex gap-4 items-center">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <label class="flex items-center gap-1 cursor-pointer">
                                                <input type="radio" name="rating" value="<?= $i ?>" required class="text-cyan-500 bg-slate-950 border-slate-800 focus:ring-0">
                                                <span class="text-xs font-bold text-slate-300"><?= $i ?> ★</span>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div>
                                    <label for="review_text" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Catatan Ulasan</label>
                                    <textarea id="review_text" name="review_text" rows="3" placeholder="Tulis masukan Anda di sini..." class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl focus:border-cyan-500/50 outline-none text-slate-200 text-xs"></textarea>
                                </div>
                                
                                <button type="submit" class="px-6 py-3 gradient-btn text-white font-bold text-xs rounded-xl shadow-md">
                                    Kirim Ulasan
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="p-6 bg-emerald-950/20 border border-emerald-900/40 rounded-3xl text-emerald-400 text-xs flex gap-3 items-center">
                            <span>✨</span>
                            <span class="font-bold">Ulasan Anda berhasil terkirim. Terima kasih atas feedback-nya!</span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Invoicing Summary -->
            <div class="space-y-8">
                <!-- Financials Card -->
                <div class="cyber-glass rounded-3xl p-8 space-y-6">
                    <h3 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">Invoicing & Timbangan</h3>
                    
                    <div class="space-y-4">
                        <!-- Weight Info -->
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Berat Timbangan Toko</p>
                            <p class="text-lg font-black text-slate-250 mt-1">
                                <?php if ($selected_order['real_weight'] !== null): ?>
                                    <?= $selected_order['real_weight'] ?> Kg <span class="text-[10px] font-semibold text-emerald-400 bg-emerald-950/80 border border-emerald-800/35 px-2 py-0.5 rounded ml-2 uppercase">Valid</span>
                                <?php else: ?>
                                    <span class="text-slate-500 text-xs font-semibold italic">Menunggu ditimbang gerai</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <!-- Grand Total -->
                        <div class="pt-4 border-t border-slate-900">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Total Tagihan Final</p>
                            <p class="text-2xl font-black text-cyan-400 mt-1">
                                <?php if ($selected_order['real_total'] !== null): ?>
                                    <?= format_rupiah($selected_order['real_total']) ?>
                                <?php else: ?>
                                    <?= format_rupiah($selected_order['estimated_total']) ?> <span class="text-[9px] text-slate-500 font-semibold block mt-0.5">(Estimasi Awal)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <!-- Payment Status -->
                        <div class="pt-4 border-t border-slate-900">
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Status Pembayaran</p>
                            <span class="inline-flex px-3 py-1.5 text-[10px] font-bold rounded-xl uppercase tracking-wider <?php
                                if ($selected_order['payment_status'] === 'pending') echo 'bg-amber-950 text-amber-400 border border-amber-900/30';
                                elseif ($selected_order['payment_status'] === 'approved') echo 'bg-emerald-950 text-emerald-400 border border-emerald-900/30';
                                else echo 'bg-rose-950 text-rose-400 border border-rose-900/30';
                            ?>">
                                <?= $selected_order['payment_status'] ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Proof of Payment Receipt -->
                <div class="cyber-glass rounded-3xl p-8 space-y-4">
                    <h3 class="text-sm font-bold text-white border-b border-slate-900 pb-3">Bukti Pembayaran</h3>
                    <?php if (!empty($selected_order['payment_receipt'])): ?>
                        <div class="rounded-xl overflow-hidden border border-slate-800">
                            <img src="uploads/<?= $selected_order['payment_receipt'] ?>" alt="Bukti Transfer" class="w-full h-auto object-cover max-h-48 hover:scale-105 transition-transform duration-300">
                        </div>
                    <?php else: ?>
                        <p class="text-xs text-slate-500 italic">Bukti transfer belum diunggah.</p>
                    <?php endif; ?>

                    <?php if ($selected_order['payment_status'] !== 'approved'): ?>
                        <!-- Upload Form on tracking page -->
                        <form action="track.php" method="POST" enctype="multipart/form-data" class="pt-4 border-t border-slate-900 space-y-4">
                            <input type="hidden" name="action" value="upload_receipt">
                            <input type="hidden" name="order_id" value="<?= $selected_order['id'] ?>">
                            
                            <!-- ATM bank account details -->
                            <div class="p-3 bg-slate-950/80 border border-slate-900 rounded-xl text-[10px] text-slate-500 leading-relaxed">
                                <strong>Detail Rekening Transfer Bank:</strong><br>
                                • BCA: 123-456-7890 (a.n. PT CleanWave)<br>
                                • Mandiri: 987-654-3210 (a.n. PT CleanWave)
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Pilih Foto Bukti Transfer</label>
                                <input type="file" name="payment_receipt" required accept="image/*" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-950 file:text-sky-400 hover:file:bg-sky-900 cursor-pointer">
                            </div>
                            
                            <button type="submit" class="w-full py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs rounded-xl shadow-sm transition-colors">
                                Kirim Bukti Pembayaran
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    <?php endif; ?>
</div>

<?php
require_once 'footer.php';
?>
