<?php
require_once 'config.php';

if (empty($_SESSION['cart'])) {
    set_flash_message('warning', 'Keranjang Anda kosong, silakan pilih layanan terlebih dahulu.');
    header("Location: catalog.php");
    exit;
}

// Calculate base subtotal
$subtotal = 0;
$ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));

try {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $services = $stmt->fetchAll();
    
    $cart_services = [];
    foreach ($services as $service) {
        $qty = $_SESSION['cart'][$service['id']];
        $item_total = $service['price'] * $qty;
        $subtotal += $item_total;
        $cart_services[] = [
            'service' => $service,
            'qty' => $qty,
            'total' => $item_total
        ];
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = sanitize(filter_input(INPUT_POST, 'customer_name', FILTER_DEFAULT));
    $customer_whatsapp = sanitize(filter_input(INPUT_POST, 'customer_whatsapp', FILTER_DEFAULT));
    $perfume = sanitize(filter_input(INPUT_POST, 'perfume', FILTER_DEFAULT));
    $speed = sanitize(filter_input(INPUT_POST, 'speed', FILTER_DEFAULT));

    if (empty($customer_name) || empty($customer_whatsapp) || empty($perfume) || empty($speed)) {
        set_flash_message('error', 'Semua kolom formulir wajib diisi.');
    } else {
        $receipt_filename = null;
        $upload_ok = true;
        
        if (isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['payment_receipt']['error'] === UPLOAD_ERR_OK) {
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
                    
                    if (!move_uploaded_file($file_tmp, $target_path)) {
                        set_flash_message('error', 'Gagal menyimpan file bukti transfer.');
                        $upload_ok = false;
                    }
                } else {
                    set_flash_message('error', 'Format file bukti transfer tidak valid. Hanya JPG, JPEG, dan PNG.');
                    $upload_ok = false;
                }
            } else {
                set_flash_message('error', 'Gagal mengunggah file bukti transfer.');
                $upload_ok = false;
            }
        }

        if ($upload_ok) {
            $speed_markup = ($speed === 'express') ? ($subtotal * (EXPRESS_MARKUP_PERCENT / 100)) : 0;
            $perfume_price = isset(PERFUME_OPTIONS[$perfume]) ? PERFUME_OPTIONS[$perfume] : 0;
            $estimated_total = $subtotal + $speed_markup + $perfume_price;
            
            $order_id = generate_order_id();
            
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("
                    INSERT INTO orders (id, customer_name, customer_whatsapp, perfume, speed, estimated_total, payment_receipt, payment_status, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'Antrean')
                ");
                $stmt->execute([
                    $order_id,
                    $customer_name,
                    $customer_whatsapp,
                    $perfume,
                    $speed,
                    $estimated_total,
                    $receipt_filename
                ]);
                
                $stmtItem = $pdo->prepare("
                    INSERT INTO order_items (order_id, service_id, qty, price_at_order)
                    VALUES (?, ?, ?, ?)
                ");
                foreach ($cart_services as $item) {
                    $stmtItem->execute([
                        $order_id,
                        $item['service']['id'],
                        $item['qty'],
                        $item['service']['price']
                    ]);
                }
                
                $pdo->commit();
                $_SESSION['cart'] = [];
                
                set_flash_message('success', 'Pesanan berhasil dibuat! ID Pesanan Anda: ' . $order_id);
                header("Location: track.php?search=" . $order_id);
                exit;
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                if (file_exists('uploads/' . $receipt_filename)) {
                    unlink('uploads/' . $receipt_filename);
                }
                set_flash_message('error', 'Terjadi kesalahan sistem saat membuat pesanan: ' . $e->getMessage());
            }
        }
    }
}

require_once 'header.php';
?>

<!-- Header -->
<section class="relative overflow-hidden py-12 border-b border-slate-900 bg-slate-950/20">
    <div class="max-w-7xl mx-auto px-4 relative z-10">
        <h1 class="text-3xl font-black text-white tracking-tight">Checkout Pemesanan</h1>
        <p class="text-slate-400 mt-2 text-xs">Lengkapi rincian pesanan dan preferensi pengerjaan laundry Anda.</p>
    </div>
</section>

<!-- Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 relative z-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12 items-start">
        
        <!-- Left & Middle: Checkout Form -->
        <div class="lg:col-span-2">
            <form action="checkout.php" method="POST" enctype="multipart/form-data" class="space-y-8">
                
                <!-- 1. Customer Information -->
                <div class="cyber-glass p-8 rounded-3xl space-y-6">
                    <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 flex items-center gap-2 tracking-tight">
                        <span class="text-cyan-400">①</span> Informasi Pelanggan
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="customer_name" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Nama Lengkap</label>
                            <input type="text" id="customer_name" name="customer_name" required placeholder="Masukkan nama lengkap" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl focus:border-cyan-500/50 outline-none text-slate-200 placeholder-slate-700 text-sm">
                        </div>
                        <div>
                            <label for="customer_whatsapp" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Nomor WhatsApp</label>
                            <input type="text" id="customer_whatsapp" name="customer_whatsapp" required placeholder="Contoh: 0812345678" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl focus:border-cyan-500/50 outline-none text-slate-200 placeholder-slate-700 text-sm">
                        </div>
                    </div>
                </div>

                <!-- 2. Services Configuration -->
                <div class="cyber-glass p-8 rounded-3xl space-y-6">
                    <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 flex items-center gap-2 tracking-tight">
                        <span class="text-cyan-400">②</span> Preferensi Laundry
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Perfume Selection -->
                        <div>
                            <label for="perfume" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Pilihan Parfum</label>
                            <select id="perfume" name="perfume" onchange="calculateTotal()" class="w-full px-4 py-3 bg-slate-950 border border-slate-800 rounded-xl focus:border-cyan-500/50 outline-none text-slate-200 text-sm">
                                <option value="Standard">Standard (Gratis)</option>
                                <option value="Lavender">Premium Lavender (+Rp 2.000)</option>
                                <option value="Sakura">Premium Sakura (+Rp 2.000)</option>
                                <option value="Vanilla">Premium Vanilla (+Rp 2.000)</option>
                                <option value="None">Tanpa Parfum (Gratis)</option>
                            </select>
                        </div>
                        
                        <!-- Speed / Urgency -->
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Kecepatan Pengerjaan</label>
                            <div class="grid grid-cols-2 gap-4">
                                <label class="border border-slate-800 bg-slate-950/40 rounded-xl p-4 flex flex-col cursor-pointer hover:bg-slate-900/40 transition-all relative">
                                    <input type="radio" name="speed" value="regular" checked onchange="calculateTotal()" class="absolute right-3 top-3 text-cyan-500 bg-slate-950 border-slate-800 focus:ring-0">
                                    <span class="font-bold text-white text-sm">Regular</span>
                                    <span class="text-[10px] text-slate-500 mt-1">2-3 Hari Kerja</span>
                                    <span class="text-[11px] text-slate-400 mt-2 font-medium">Harga Normal</span>
                                </label>
                                <label class="border border-slate-800 bg-slate-950/40 rounded-xl p-4 flex flex-col cursor-pointer hover:bg-slate-900/40 transition-all relative">
                                    <input type="radio" name="speed" value="express" onchange="calculateTotal()" class="absolute right-3 top-3 text-cyan-500 bg-slate-950 border-slate-800 focus:ring-0">
                                    <span class="font-bold text-white text-sm">⚡ Express</span>
                                    <span class="text-[10px] text-slate-500 mt-1">&lt; 24 Jam Kerja</span>
                                    <span class="text-[11px] text-cyan-400 mt-2 font-semibold">+50% Biaya</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Payment details & receipt upload -->
                <div class="cyber-glass p-8 rounded-3xl space-y-6">
                    <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 flex items-center gap-2 tracking-tight">
                        <span class="text-cyan-400">③</span> Pembayaran & Bukti Transfer
                    </h2>
                    
                    <!-- Guidance information -->
                    <div class="p-4 bg-cyan-950/20 border border-cyan-800/20 text-cyan-300 text-xs rounded-2xl flex gap-3">
                        <span>💡</span>
                        <p class="leading-relaxed">
                            <strong>Alur Pembayaran Transparan:</strong> Karena berat baju baru diketahui pasti setelah ditimbang di toko, Anda bisa checkout **tanpa bayar sekarang (opsional)**. Selesai checkout, bawa baju Anda ke toko kami, lalu bayar nominal aslinya di halaman **Lacak Pesanan** setelah admin menginput berat timbangan riil.
                        </p>
                    </div>

                    <div class="p-6 bg-slate-950/40 rounded-2xl border border-slate-900 space-y-4">
                        <h3 class="text-sm font-bold text-slate-300">Detail Rekening Transfer Bank</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                            <div class="bg-slate-950/80 p-4 rounded-xl border border-slate-850">
                                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Bank BCA</p>
                                <p class="text-base font-bold text-white mt-1">123-456-7890</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">a.n. PT CleanWave Indonesia</p>
                            </div>
                            <div class="bg-white/5 p-4 rounded-xl border border-white/5">
                                <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Bank Mandiri</p>
                                <p class="text-base font-bold text-white mt-1">987-654-3210</p>
                                <p class="text-[10px] text-slate-500 mt-0.5">a.n. PT CleanWave Indonesia</p>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <label for="payment_receipt" class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-2">Unggah Bukti Transfer (Opsional - Bisa diunggah nanti)</label>
                        <div class="border border-slate-800 hover:border-cyan-500/50 bg-slate-950/30 rounded-2xl p-6 text-center cursor-pointer hover:bg-slate-950/50 transition-colors relative">
                            <input type="file" id="payment_receipt" name="payment_receipt" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" onchange="previewFile(event)">
                            <div class="space-y-2" id="upload_placeholder">
                                <span class="text-4xl block">📸</span>
                                <p class="text-sm font-bold text-slate-300">Klik untuk memilih file foto</p>
                                <p class="text-xs text-slate-500">Atau seret dan lepaskan file foto di sini</p>
                            </div>
                            <div class="hidden flex items-center justify-center gap-3" id="upload_preview">
                                <span class="text-2xl">📄</span>
                                <div class="text-left">
                                    <p class="text-sm font-bold text-slate-200" id="file_name_label">Filename.jpg</p>
                                    <p class="text-xs text-cyan-400 font-bold" onclick="document.getElementById('payment_receipt').click(); event.stopPropagation();">Ganti File</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Order -->
                <button type="submit" class="w-full py-5 gradient-btn text-white font-bold rounded-2xl shadow-lg">
                    Konfirmasi & Kirim Pesanan
                </button>
            </form>
        </div>
        
        <!-- Right Column: Order Summary Checklist -->
        <div class="space-y-6">
            <div class="cyber-glass p-8 rounded-3xl space-y-6 sticky top-28">
                <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">Rincian Paket</h2>
                
                <div class="divide-y divide-slate-900 max-h-60 overflow-y-auto pr-2 space-y-4">
                    <?php foreach ($cart_services as $item): ?>
                        <div class="flex justify-between items-start pt-4 first:pt-0">
                            <div>
                                <h4 class="text-xs font-bold text-slate-300"><?= sanitize($item['service']['name']) ?></h4>
                                <p class="text-[10px] text-slate-500 mt-0.5"><?= $item['qty'] ?> <?= $item['service']['unit'] ?> x <?= format_rupiah($item['service']['price']) ?></p>
                            </div>
                            <span class="text-xs font-bold text-white"><?= format_rupiah($item['total']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="border-t border-slate-900 pt-6 space-y-3">
                    <div class="flex justify-between text-xs text-slate-500">
                        <span>Subtotal Item</span>
                        <span class="font-bold text-slate-300" id="summary_subtotal"><?= format_rupiah($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-500">
                        <span>Biaya Express (+50%)</span>
                        <span class="font-bold text-slate-300" id="summary_speed_markup">Rp 0</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-500">
                        <span>Biaya Parfum</span>
                        <span class="font-bold text-slate-300" id="summary_perfume_cost">Rp 0</span>
                    </div>
                    <div class="flex justify-between items-baseline pt-4 border-t border-slate-900">
                        <span class="text-white font-extrabold text-xs">Total Estimasi</span>
                        <span class="text-2xl font-black text-cyan-400" id="summary_grand_total"><?= format_rupiah($subtotal) ?></span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    const baseSubtotal = <?= $subtotal ?>;

    function formatRupiah(number) {
        return 'Rp ' + number.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function calculateTotal() {
        // 1. Get perfume selection
        const perfumeSelect = document.getElementById('perfume');
        const perfume = perfumeSelect.value;
        let perfumeCost = 0;
        if (perfume === 'Lavender' || perfume === 'Sakura' || perfume === 'Vanilla') {
            perfumeCost = 2000;
        }

        // 2. Get speed selection
        const speedRadios = document.getElementsByName('speed');
        let speed = 'regular';
        for (const radio of speedRadios) {
            if (radio.checked) {
                speed = radio.value;
                break;
            }
        }
        let speedMarkup = 0;
        if (speed === 'express') {
            speedMarkup = baseSubtotal * 0.5;
        }

        // 3. Calculate grand total
        const grandTotal = baseSubtotal + speedMarkup + perfumeCost;

        // 4. Update UI labels
        document.getElementById('summary_speed_markup').innerText = formatRupiah(speedMarkup);
        document.getElementById('summary_perfume_cost').innerText = formatRupiah(perfumeCost);
        document.getElementById('summary_grand_total').innerText = formatRupiah(grandTotal);
    }

    function previewFile(event) {
        const input = event.target;
        const file = input.files[0];
        
        if (file) {
            document.getElementById('upload_placeholder').classList.add('hidden');
            document.getElementById('upload_preview').classList.remove('hidden');
            document.getElementById('file_name_label').innerText = file.name;
        }
    }

    window.addEventListener('DOMContentLoaded', calculateTotal);
</script>

<?php
require_once 'footer.php';
?>
