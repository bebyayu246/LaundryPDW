<?php
require_once __DIR__ . '/../config.php';
require_admin_login();

$edit_order = null;
$edit_items = [];

// 1. Handle GET Request to Populate Edit Modal/Form
if (isset($_GET['edit_id'])) {
    $edit_id = sanitize($_GET['edit_id']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_order = $stmt->fetch();
        
        if ($edit_order) {
            // Fetch items for this order
            $stmt_items = $pdo->prepare("
                SELECT oi.*, s.name, s.category, s.unit 
                FROM order_items oi
                JOIN services s ON oi.service_id = s.id
                WHERE oi.order_id = ?
            ");
            $stmt_items->execute([$edit_id]);
            $edit_items = $stmt_items->fetchAll();
        } else {
            set_flash_message('error', 'Pesanan tidak ditemukan.');
            header("Location: orders.php");
            exit;
        }
    } catch (PDOException $e) {
        die("Error fetching order: " . $e->getMessage());
    }
}

// 2. Handle GET Request to Delete Order
if (isset($_GET['delete_id'])) {
    $delete_id = sanitize($_GET['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$delete_id]);
        set_flash_message('success', 'Pesanan ' . $delete_id . ' berhasil dihapus secara permanen.');
    } catch (PDOException $e) {
        set_flash_message('error', 'Gagal menghapus pesanan: ' . $e->getMessage());
    }
    header("Location: orders.php");
    exit;
}

// 3. Handle POST Request to Update Order (Status, Payment, Weights)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    $order_id = sanitize($_POST['order_id']);
    $payment_status = sanitize($_POST['payment_status']);
    $status = sanitize($_POST['status']);
    $item_qtys = isset($_POST['qty']) ? $_POST['qty'] : [];

    try {
        // Fetch order details for recalculation (speed & perfume)
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $ord = $stmt->fetch();
        
        if ($ord) {
            $pdo->beginTransaction();
            
            $new_subtotal = 0;
            $new_real_weight = 0;
            
            // Update individual item quantities and calculate base subtotal
            $stmt_up_item = $pdo->prepare("UPDATE order_items SET qty = ? WHERE id = ?");
            
            // Re-fetch items with service category details for weight sum
            $stmt_items = $pdo->prepare("
                SELECT oi.id, oi.price_at_order, s.category 
                FROM order_items oi
                JOIN services s ON oi.service_id = s.id
                WHERE oi.order_id = ?
            ");
            $stmt_items->execute([$order_id]);
            $db_items = $stmt_items->fetchAll();
            
            foreach ($db_items as $item) {
                $item_id = $item['id'];
                $new_qty = isset($item_qtys[$item_id]) ? (float)$item_qtys[$item_id] : 0;
                
                // Update in database
                $stmt_up_item->execute([$new_qty, $item_id]);
                
                // Accumulate totals
                $new_subtotal += ($item['price_at_order'] * $new_qty);
                if ($item['category'] === 'kiloan') {
                    $new_real_weight += $new_qty;
                }
            }
            
            // Apply speed markup & perfume cost
            $speed_markup = ($ord['speed'] === 'express') ? ($new_subtotal * (EXPRESS_MARKUP_PERCENT / 100)) : 0;
            $perfume_price = isset(PERFUME_OPTIONS[$ord['perfume']]) ? PERFUME_OPTIONS[$ord['perfume']] : 0;
            $new_real_total = $new_subtotal + $speed_markup + $perfume_price;
            
            // Update orders table
            $stmt_up_order = $pdo->prepare("
                UPDATE orders 
                SET real_weight = ?, real_total = ?, payment_status = ?, status = ? 
                WHERE id = ?
            ");
            $stmt_up_order->execute([
                $new_real_weight,
                $new_real_total,
                $payment_status,
                $status,
                $order_id
            ]);
            
            $pdo->commit();
            set_flash_message('success', 'Pesanan ' . $order_id . ' berhasil diperbarui!');
            
        } else {
            set_flash_message('error', 'Pesanan tidak valid.');
        }
        
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash_message('error', 'Gagal memperbarui pesanan: ' . $e->getMessage());
    }
    header("Location: orders.php" . ($order_id ? "?edit_id=" . $order_id : ""));
    exit;
}

require_once 'header.php';

// 4. Query all orders to list (with filters)
$status_filter = isset($_GET['status_filter']) ? sanitize($_GET['status_filter']) : '';
$search_query = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$orders = [];
try {
    $sql = "SELECT * FROM orders WHERE 1=1";
    $params = [];
    
    if (!empty($status_filter)) {
        $sql .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($search_query)) {
        $sql .= " AND (id LIKE ? OR customer_name LIKE ? OR customer_whatsapp LIKE ?)";
        $params[] = '%' . $search_query . '%';
        $params[] = '%' . $search_query . '%';
        $params[] = '%' . $search_query . '%';
    }
    
    // Sort express first, then newest
    $sql .= " ORDER BY CASE WHEN speed = 'express' AND status != 'Selesai & Siap Diambil' THEN 1 ELSE 2 END ASC, created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error listing orders: " . $e->getMessage());
}
?>

<div class="space-y-10">
    <!-- Filters & Search Bar -->
    <div class="bg-white border border-slate-200/80 p-6 rounded-3xl shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
        <!-- Status filter links -->
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="orders.php" class="px-4 py-2.5 rounded-xl font-bold border transition-all <?= empty($status_filter) ? 'bg-slate-800 text-white border-transparent' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>">Semua</a>
            <?php foreach (['Antrean', 'Sedang Dicuci', 'Dijemur', 'Selesai & Siap Diambil', 'Sudah Diambil'] as $st): ?>
                <a href="orders.php?status_filter=<?= urlencode($st) ?>" class="px-4 py-2.5 rounded-xl font-bold border transition-all <?= ($status_filter === $st) ? 'bg-slate-800 text-white border-transparent' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' ?>"><?= $st ?></a>
            <?php endforeach; ?>
        </div>
        
        <!-- Search form -->
        <form action="orders.php" method="GET" class="flex gap-2">
            <?php if (!empty($status_filter)): ?>
                <input type="hidden" name="status_filter" value="<?= sanitize($status_filter) ?>">
            <?php endif; ?>
            <input type="text" name="search" value="<?= sanitize($search_query) ?>" placeholder="Cari ID / Nama / WhatsApp..." class="px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 focus:border-sky-500/60 focus:ring-1 focus:ring-sky-500/20 outline-none transition-all placeholder-slate-400 font-mono">
            <button type="submit" class="px-5 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-extrabold text-xs rounded-xl shadow-sm font-mono uppercase">Cari</button>
        </form>
    </div>

    <!-- Edit Order Drawer / Form (Shows if edit_id is active) -->
    <?php if ($edit_order): ?>
        <div class="bg-white border border-slate-200 shadow-lg p-8 grid grid-cols-1 lg:grid-cols-3 gap-10 items-start relative rounded-3xl">
            <!-- Close Button -->
            <a href="orders.php" class="absolute top-6 right-6 text-slate-450 hover:text-slate-700 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </a>
            
            <div class="lg:col-span-2 space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[9px] font-bold text-sky-600 bg-sky-50 border border-sky-200/60 px-2.5 py-1 rounded-md font-mono uppercase tracking-wider">Order Management Console</span>
                    <h2 class="text-xl font-extrabold text-slate-900 mt-3 leading-tight">ID Pesanan: <?= $edit_order['id'] ?></h2>
                    <p class="text-xs text-slate-500 mt-1 font-medium font-mono uppercase">[ SYS_ORDER_UPDATE_NODE ]</p>
                </div>
                
                <form action="orders.php" method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="update_order">
                    <input type="hidden" name="order_id" value="<?= $edit_order['id'] ?>">
                    
                    <!-- Customer Summary details -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs bg-slate-50 p-4 rounded-xl border border-slate-200/65">
                        <div>
                            <p class="text-slate-400 font-bold uppercase font-mono text-[9px]">Nama</p>
                            <p class="font-bold text-slate-800 mt-1"><?= sanitize($edit_order['customer_name']) ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase font-mono text-[9px]">WhatsApp</p>
                            <p class="font-semibold text-sky-600 mt-1 font-mono"><?= sanitize($edit_order['customer_whatsapp']) ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase font-mono text-[9px]">Parfum</p>
                            <p class="font-bold text-slate-800 mt-1"><?= sanitize($edit_order['perfume']) ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase font-mono text-[9px]">Layanan Speed</p>
                            <p class="font-bold text-amber-600 mt-1 capitalize font-mono"><?= sanitize($edit_order['speed']) ?></p>
                        </div>
                    </div>

                    <!-- 1. Real Weight Input Form for Cart Items -->
                    <div class="space-y-4">
                        <h3 class="text-xs font-bold text-slate-450 uppercase tracking-widest font-mono">1. Konfirmasi Detail & Timbangan Riil</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach ($edit_items as $item): ?>
                                <div class="flex items-center justify-between gap-4 p-4 bg-slate-50/50 border border-slate-200 rounded-xl hover:border-slate-300 transition-colors">
                                    <div>
                                        <h4 class="text-xs font-bold text-slate-800"><?= sanitize($item['name']) ?></h4>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5 uppercase">Estimasi: <?= $item['qty'] ?> <?= $item['unit'] ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="number" 
                                               name="qty[<?= $item['id'] ?>]" 
                                               value="<?= $item['qty'] ?>" 
                                               step="<?= ($item['category'] == 'kiloan') ? '0.1' : '1' ?>" 
                                               min="0.1" 
                                               required 
                                               class="w-20 px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-center font-bold text-slate-800 font-mono text-sm focus:border-sky-500 outline-none">
                                        <span class="text-[10px] text-slate-400 font-bold uppercase font-mono"><?= $item['unit'] ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 2. Form Options: Payment & Laundry Status -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                        <!-- Payment Status Select -->
                        <div>
                            <label for="payment_status" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 font-mono">2. Persetujuan Pembayaran</label>
                            <select id="payment_status" name="payment_status" class="w-full px-4 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl text-sm font-semibold focus:border-sky-500 outline-none">
                                <option value="pending" <?= $edit_order['payment_status'] === 'pending' ? 'selected' : '' ?>>PENDING (Menunggu Transfer)</option>
                                <option value="approved" class="text-emerald-700" <?= $edit_order['payment_status'] === 'approved' ? 'selected' : '' ?>>APPROVED (Pembayaran Valid)</option>
                                <option value="rejected" class="text-rose-700" <?= $edit_order['payment_status'] === 'rejected' ? 'selected' : '' ?>>REJECTED (Ditolak / Gagal)</option>
                            </select>
                        </div>
                        
                        <!-- Wash Status Select -->
                        <div>
                            <label for="status" class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 font-mono">3. Pembaruan Status Cucian</label>
                            <select id="status" name="status" class="w-full px-4 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl text-sm font-semibold focus:border-sky-500 outline-none">
                                <option value="Antrean" <?= $edit_order['status'] === 'Antrean' ? 'selected' : '' ?>>Antrean</option>
                                <option value="Sedang Dicuci" class="text-blue-755" <?= $edit_order['status'] === 'Sedang Dicuci' ? 'selected' : '' ?>>Sedang Dicuci</option>
                                <option value="Dijemur" class="text-purple-755" <?= $edit_order['status'] === 'Dijemur' ? 'selected' : '' ?>>Dijemur</option>
                                <option value="Selesai & Siap Diambil" class="text-emerald-755" <?= $edit_order['status'] === 'Selesai & Siap Diambil' ? 'selected' : '' ?>>Selesai & Siap Diambil</option>
                                <option value="Sudah Diambil" class="text-slate-400" <?= $edit_order['status'] === 'Sudah Diambil' ? 'selected' : '' ?>>Sudah Diambil (Selesai & Diambil)</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-4 flex flex-wrap gap-3">
                        <button type="submit" class="flex-grow py-3.5 gradient-btn text-white font-extrabold text-xs tracking-wider uppercase rounded-xl shadow-md font-mono">
                            Commit Order Updates
                        </button>
                        <a href="orders.php?delete_id=<?= $edit_order['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data pesanan <?= $edit_order['id'] ?> secara permanen? Data yang telah terhapus tidak dapat dipulihkan.')" class="px-5 py-3.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 hover:border-rose-450 font-bold text-xs rounded-xl transition-all flex items-center justify-center font-mono">
                            DELETE ORDER
                        </a>
                        <a href="orders.php" class="px-5 py-3.5 border border-slate-200 text-slate-500 hover:bg-slate-50 text-xs font-bold font-mono rounded-xl transition-all flex items-center justify-center">
                            CANCEL
                        </a>
                    </div>
                </form>
            </div>

            <!-- Right Column: Receipt Verification (With Scanning Laser line) -->
            <div class="space-y-6 bg-slate-55 p-6 rounded-2xl border border-slate-200">
                <h3 class="text-xs font-bold text-slate-800 border-b border-slate-200 pb-3 font-mono uppercase tracking-wider">Verification Bank Receipt</h3>
                
                <div class="space-y-4">
                    <?php if (!empty($edit_order['payment_receipt'])): ?>
                        <div class="rounded-xl overflow-hidden border border-slate-200 bg-white p-2 relative group shadow-md">
                            <!-- Glowing laser line animation -->
                            <div class="absolute inset-x-0 h-0.5 bg-cyan-400 drop-shadow-[0_0_8px_rgba(34,211,238,0.7)] scanner-line z-10 pointer-events-none"></div>
                            
                            <a href="../uploads/<?= $edit_order['payment_receipt'] ?>" target="_blank" title="Klik untuk membuka di tab baru">
                                <img src="../uploads/<?= $edit_order['payment_receipt'] ?>" alt="Bukti Transfer" class="w-full h-auto object-cover max-h-80 opacity-90 group-hover:opacity-100 transition-opacity duration-300">
                            </a>
                        </div>
                        <p class="text-[9px] text-slate-400 italic text-center font-mono">[CLICK IMAGE TO ZOOM IN NEW TAB]</p>
                    <?php else: ?>
                        <div class="flex flex-col items-center justify-center py-12 border border-dashed border-slate-250 rounded-xl bg-slate-50">
                            <span class="text-2xl text-slate-400">📷</span>
                            <p class="text-xs text-slate-500 italic mt-2">Tidak ada foto bukti transfer.</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="pt-4 border-t border-slate-200 text-xs space-y-2.5 font-mono">
                        <div class="flex justify-between">
                            <span class="text-slate-400 uppercase text-[10px]">Estimated Price</span>
                            <span class="font-bold text-slate-600"><?= format_rupiah($edit_order['estimated_total']) ?></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400 uppercase text-[10px]">Final Bill (Real)</span>
                            <span class="font-bold text-sky-600 text-sm"><?= $edit_order['real_total'] !== null ? format_rupiah($edit_order['real_total']) : '<span class="text-slate-450 font-medium">Uncalculated</span>' ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Orders Master Table List -->
    <div class="bg-white border border-slate-200/80 shadow-sm rounded-3xl overflow-hidden">
        <div class="p-8 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Semua Transaksi Pesanan</h2>
                <p class="text-xs text-slate-500 mt-1 font-medium font-mono uppercase">[ SYS_ORDER_LOGS_NODE ]</p>
            </div>
            <span class="text-[10px] font-bold text-slate-500 bg-slate-100 border border-slate-200 px-3.5 py-1.5 rounded-lg font-mono">TOTAL: <?= count($orders) ?> ENTRIES</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] uppercase font-bold text-slate-450 tracking-wider bg-slate-50/30">
                        <th class="py-4 px-6 font-mono">ID Nota</th>
                        <th class="py-4 px-6">Pelanggan</th>
                        <th class="py-4 px-6 font-mono">Layanan</th>
                        <th class="py-4 px-6">Timbangan</th>
                        <th class="py-4 px-6">Total Harga</th>
                        <th class="py-4 px-6 font-mono">Bayar</th>
                        <th class="py-4 px-6">Status Cucian</th>
                        <th class="py-4 px-6 text-center font-mono">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 font-medium italic font-mono">[TIDAK ADA DATA PESANAN YANG SESUAI]</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr class="hover:bg-slate-50/30 transition-all duration-150 <?= ($ord['speed'] === 'express' && $ord['status'] !== 'Selesai & Siap Diambil') ? 'bg-amber-50/15' : '' ?>">
                                <td class="py-4 px-6 font-bold text-slate-900 font-mono"><?= $ord['id'] ?></td>
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-800 text-xs"><?= sanitize($ord['customer_name']) ?></div>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $ord['customer_whatsapp']) ?>" target="_blank" class="text-[10px] text-sky-650 font-mono mt-0.5 hover:underline block">
                                        💬 <?= sanitize($ord['customer_whatsapp']) ?>
                                    </a>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if ($ord['speed'] === 'express'): ?>
                                        <span class="inline-flex px-2 py-0.5 rounded text-[8px] font-bold bg-amber-50 text-amber-700 border border-amber-200 font-mono uppercase">
                                            ⚡ EXPRESS
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex px-2 py-0.5 rounded text-[8px] font-bold bg-slate-100 text-slate-500 border border-slate-200 font-mono uppercase">
                                            REGULAR
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 font-bold text-slate-700 font-mono text-xs">
                                    <?= $ord['real_weight'] !== null ? $ord['real_weight'] . ' kg' : '<span class="text-[10px] text-slate-400 font-normal italic font-sans">Belum timbang</span>' ?>
                                </td>
                                <td class="py-4 px-6 font-mono text-xs">
                                    <div class="font-bold text-slate-900">
                                        <?= $ord['real_total'] !== null ? format_rupiah($ord['real_total']) : format_rupiah($ord['estimated_total']) ?>
                                    </div>
                                    <?php if ($ord['real_total'] === null): ?>
                                        <span class="text-[9px] font-semibold text-slate-400 font-sans">(Estimasi)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider font-mono <?php
                                        if ($ord['payment_status'] === 'pending') echo 'bg-amber-50 text-amber-700 border border-amber-200';
                                        elseif ($ord['payment_status'] === 'approved') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                                        else echo 'bg-rose-50 text-rose-700 border border-rose-200';
                                    ?>">
                                        <?= $ord['payment_status'] ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wide font-mono <?php
                                        if ($ord['status'] === 'Antrean') echo 'bg-slate-100 text-slate-500 border border-slate-200';
                                        elseif ($ord['status'] === 'Sedang Dicuci') echo 'bg-blue-50 text-blue-700 border border-blue-200';
                                        elseif ($ord['status'] === 'Dijemur') echo 'bg-purple-50 text-purple-700 border border-purple-200';
                                        elseif ($ord['status'] === 'Selesai & Siap Diambil') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                                        else echo 'bg-slate-100 text-slate-500 border border-slate-200';
                                    ?>">
                                        <?= $ord['status'] ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center font-mono space-x-2">
                                    <a href="orders.php?edit_id=<?= $ord['id'] ?>" class="text-xs font-bold text-sky-600 hover:text-sky-800 transition-colors">[MANAGE]</a>
                                    <a href="orders.php?delete_id=<?= $ord['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data pesanan <?= $ord['id'] ?> secara permanen? Data yang telah terhapus tidak dapat dipulihkan.')" class="text-xs font-bold text-rose-600 hover:text-rose-800 transition-colors">[DELETE]</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
