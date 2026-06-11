<?php
require_once 'config.php';

// Handle Actions (Update, Delete, Clear)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'update') {
        if (isset($_POST['qty']) && is_array($_POST['qty'])) {
            foreach ($_POST['qty'] as $service_id => $qty) {
                $service_id = (int)$service_id;
                $qty = (float)$qty;
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$service_id]);
                } else {
                    $_SESSION['cart'][$service_id] = $qty;
                }
            }
            set_flash_message('success', 'Keranjang berhasil diperbarui!');
        }
    } elseif ($action === 'delete') {
        $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
        if ($service_id) {
            unset($_SESSION['cart'][$service_id]);
            set_flash_message('success', 'Item berhasil dihapus dari keranjang.');
        }
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash_message('success', 'Keranjang berhasil dikosongkan.');
    }
    header("Location: cart.php");
    exit;
}

require_once 'header.php';

// Fetch items currently in cart
$cart_items = [];
$subtotal = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $services = $stmt->fetchAll();
        
        foreach ($services as $service) {
            $qty = $_SESSION['cart'][$service['id']];
            $item_total = $service['price'] * $qty;
            $subtotal += $item_total;
            
            $cart_items[] = [
                'id' => $service['id'],
                'name' => $service['name'],
                'category' => $service['category'],
                'price' => $service['price'],
                'unit' => $service['unit'],
                'qty' => $qty,
                'total' => $item_total
            ];
        }
    } catch (PDOException $e) {
        die("Error fetching cart items: " . $e->getMessage());
    }
}
?>

<!-- Cart Header -->
<section class="relative overflow-hidden py-12 border-b border-slate-900 bg-slate-950/20">
    <div class="max-w-7xl mx-auto px-4 relative z-10">
        <h1 class="text-3xl font-black text-white tracking-tight">Keranjang Digital</h1>
        <p class="text-slate-400 mt-2 text-xs">Kelola estimasi dan berat cucian Anda sebelum checkout.</p>
    </div>
</section>

<!-- Main Layout -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 relative z-10">
    <?php if (empty($cart_items)): ?>
        <!-- Empty Cart State -->
        <div class="text-center py-20 cyber-glass rounded-3xl max-w-xl mx-auto">
            <span class="text-6xl mb-6 block">🧺</span>
            <h2 class="text-2xl font-bold text-white mb-2">Keranjang Belanja Kosong</h2>
            <p class="text-slate-400 mb-8 max-w-sm mx-auto text-xs leading-relaxed">
                Anda belum memilih paket laundry apapun. Kunjungi katalog digital kami untuk mencari paket.
            </p>
            <a href="catalog.php" class="inline-flex items-center justify-center px-8 py-4 rounded-xl font-bold text-white gradient-btn shadow-md">
                Pilih Paket Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-12 items-start">
            <!-- Left Side: Items Table -->
            <div class="lg:col-span-2 space-y-6">
                <form action="cart.php" method="POST">
                    <input type="hidden" name="action" value="update">
                    
                    <div class="cyber-glass rounded-3xl overflow-hidden">
                        <div class="p-8 border-b border-slate-900 flex justify-between items-center bg-slate-950/40">
                            <h2 class="text-base font-bold text-white tracking-tight">Daftar Paket Cucian</h2>
                            <button type="submit" class="text-xs font-semibold text-cyan-400 hover:text-cyan-300 transition-colors">
                                Perbarui Keranjang
                            </button>
                        </div>
                        
                        <div class="divide-y divide-slate-900">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="p-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                                    <div class="flex items-center gap-4">
                                        <div class="w-12 h-12 bg-slate-950/80 border border-slate-800 rounded-xl flex items-center justify-center font-bold text-xl">
                                            <?= ($item['category'] == 'kiloan') ? '⚖️' : '👔' ?>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-white text-sm"><?= sanitize($item['name']) ?></h3>
                                            <p class="text-[10px] text-slate-500 font-semibold mt-0.5"><?= format_rupiah($item['price']) ?> / <?= $item['unit'] ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center justify-between sm:justify-end gap-8">
                                        <!-- Quantity Input -->
                                        <div class="flex items-center border border-slate-800 rounded-xl bg-slate-950/60 overflow-hidden focus-within:border-cyan-500/50 transition-colors">
                                            <input type="number" 
                                                   name="qty[<?= $item['id'] ?>]" 
                                                   value="<?= $item['qty'] ?>" 
                                                   min="<?= ($item['category'] == 'kiloan') ? '0.5' : '1' ?>" 
                                                   step="<?= ($item['category'] == 'kiloan') ? '0.5' : '1' ?>" 
                                                   class="w-16 py-2 text-center font-bold text-slate-200 bg-transparent border-none focus:outline-none focus:ring-0 text-sm">
                                            <span class="text-xs text-slate-500 font-bold pr-3 select-none"><?= $item['unit'] ?></span>
                                        </div>
                                        
                                        <!-- Price Total -->
                                        <div class="text-right">
                                            <p class="font-bold text-cyan-400 text-sm"><?= format_rupiah($item['total']) ?></p>
                                        </div>
                                        
                                        <!-- Delete Item Button -->
                                        <button type="button" onclick="deleteItem(<?= $item['id'] ?>)" class="text-slate-500 hover:text-rose-500 transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>

                <!-- Actions under table -->
                <div class="flex justify-between items-center px-4">
                    <a href="catalog.php" class="text-xs font-semibold text-slate-400 hover:text-cyan-400 flex items-center gap-1.5 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        Tambah Paket Lagi
                    </a>
                    
                    <form action="cart.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengosongkan keranjang?')">
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="text-xs font-semibold text-rose-500 hover:text-rose-400 transition-colors">
                            Kosongkan Keranjang
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Right Side: Order Summary -->
            <div class="cyber-glass p-8 rounded-3xl space-y-6">
                <h2 class="text-base font-bold text-white border-b border-slate-900 pb-4 tracking-tight">Ringkasan Estimasi</h2>
                
                <div class="space-y-4">
                    <div class="flex justify-between text-xs text-slate-400">
                        <span>Jumlah Pilihan</span>
                        <span class="font-bold text-slate-200"><?= count($cart_items) ?> Layanan</span>
                    </div>
                    <div class="flex justify-between items-baseline pt-4 border-t border-slate-900">
                        <span class="text-white text-sm font-bold">Subtotal Tagihan</span>
                        <span class="text-2xl font-black text-cyan-400"><?= format_rupiah($subtotal) ?></span>
                    </div>
                </div>

                <div class="p-4 bg-cyan-950/20 border border-cyan-800/20 rounded-2xl flex gap-3 text-cyan-400 text-xs">
                    <span>💡</span>
                    <p class="leading-relaxed text-[11px]">
                        <strong>Catatan:</strong> Total di atas adalah estimasi awal. Nominal tagihan riil yang sah akan dikonfirmasi admin setelah cucian ditimbang di gerai.
                    </p>
                </div>
                
                <a href="checkout.php" class="block w-full py-4 text-center text-sm font-bold text-white gradient-btn rounded-xl shadow-md">
                    Lanjut Ke Checkout
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Hidden Delete Item Form -->
<form id="deleteForm" action="cart.php" method="POST" class="hidden">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="service_id" id="deleteServiceId">
</form>

<script>
    function deleteItem(serviceId) {
        if (confirm('Apakah Anda yakin ingin menghapus layanan ini?')) {
            document.getElementById('deleteServiceId').value = serviceId;
            document.getElementById('deleteForm').submit();
        }
    }
</script>

<?php
require_once 'footer.php';
?>
