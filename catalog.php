<?php
require_once 'config.php';

// Handle Add to Cart submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    $qty = filter_input(INPUT_POST, 'qty', FILTER_VALIDATE_FLOAT);

    if ($service_id && $qty && $qty > 0) {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$service_id]);
        $service = $stmt->fetch();

        if ($service) {
            if (isset($_SESSION['cart'][$service_id])) {
                $_SESSION['cart'][$service_id] += $qty;
            } else {
                $_SESSION['cart'][$service_id] = $qty;
            }
            set_flash_message('success', 'Layanan "' . $service['name'] . '" berhasil ditambahkan ke keranjang!');
            header("Location: catalog.php");
            exit;
        } else {
            set_flash_message('error', 'Layanan tidak ditemukan.');
        }
    } else {
        set_flash_message('error', 'Masukkan jumlah/berat yang valid.');
    }
}

require_once 'header.php';

// Fetch all services
$services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services ORDER BY category ASC, name ASC");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching services: " . $e->getMessage());
}

$grouped_services = [
    'kiloan' => [],
    'satuan' => []
];
foreach ($services as $service) {
    $grouped_services[$service['category']][] = $service;
}

function get_service_icon($name) {
    $name_lower = strtolower($name);
    if (strpos($name_lower, 'setrika') !== false) return '👔';
    if (strpos($name_lower, 'karpet') !== false) return '🧹';
    if (strpos($name_lower, 'bed cover') !== false) return '🛏️';
    if (strpos($name_lower, 'sepatu') !== false) return '👟';
    if (strpos($name_lower, 'lipat') !== false) return '🧺';
    return '👕';
}
?>

<!-- Catalog Hero -->
<section class="relative overflow-hidden py-16 border-b border-slate-900 bg-slate-950/20">
    <div class="max-w-7xl mx-auto px-4 text-center relative z-10">
        <h1 class="text-4xl font-black tracking-tight text-white leading-none">Katalog Layanan Digital</h1>
        <p class="text-slate-400 mt-3 max-w-xl mx-auto text-sm">Pilih layanan laundry terbaik kami. Tentukan perkiraan berat atau pcs untuk checkout.</p>
    </div>
</section>

<!-- Main Grid -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 relative z-10">
    
    <!-- Category 1: Kiloan -->
    <div class="mb-20">
        <div class="flex items-center gap-3 border-b border-slate-900 pb-4 mb-10">
            <span class="text-2xl">⚖️</span>
            <h2 class="text-2xl font-bold text-white tracking-tight">Paket Kiloan (Estimasi Berat)</h2>
            <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-cyan-950/60 text-cyan-400 border border-cyan-800/30">Per Kilogram (Kg)</span>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (empty($grouped_services['kiloan'])): ?>
                <p class="text-slate-500 text-sm">Tidak ada layanan kiloan saat ini.</p>
            <?php else: ?>
                <?php foreach ($grouped_services['kiloan'] as $service): ?>
                    <div class="cyber-glass rounded-3xl overflow-hidden flex flex-col justify-between hover:border-cyan-500/30 hover:-translate-y-1 transition-all duration-300">
                        <div class="p-8">
                            <div class="flex justify-between items-start mb-6">
                                <span class="text-4xl filter drop-shadow-md"><?= get_service_icon($service['name']) ?></span>
                                <span class="px-2.5 py-0.5 text-[10px] font-extrabold bg-cyan-950 text-cyan-400 border border-cyan-800/30 rounded-md uppercase tracking-wider">Kiloan</span>
                            </div>
                            <h3 class="text-lg font-bold text-white mb-2"><?= sanitize($service['name']) ?></h3>
                            <p class="text-slate-400 text-xs leading-relaxed mb-6 min-h-[36px]"><?= sanitize($service['description']) ?></p>
                            <div class="text-2xl font-black text-cyan-400"><?= format_rupiah($service['price']) ?><span class="text-xs font-normal text-slate-500"> / <?= $service['unit'] ?></span></div>
                        </div>
                        
                        <!-- Add to Cart Form -->
                        <div class="p-6 bg-slate-950/40 border-t border-slate-900">
                            <form action="catalog.php" method="POST" class="flex gap-3">
                                <input type="hidden" name="action" value="add_to_cart">
                                <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                
                                <div class="w-1/3 flex items-center border border-slate-800 bg-slate-950/80 rounded-xl overflow-hidden focus-within:border-cyan-500/50 transition-colors">
                                    <input type="number" name="qty" min="0.5" step="0.5" value="1.0" required class="w-full py-2.5 text-center font-bold text-slate-200 bg-transparent border-none outline-none focus:ring-0 text-sm">
                                </div>
                                
                                <button type="submit" class="w-2/3 py-3 gradient-btn text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1.5">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Tambah Item
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category 2: Satuan -->
    <div>
        <div class="flex items-center gap-3 border-b border-slate-900 pb-4 mb-10">
            <span class="text-2xl">👔</span>
            <h2 class="text-2xl font-bold text-white tracking-tight">Paket Satuan (Per Item)</h2>
            <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-indigo-950/60 text-indigo-400 border border-indigo-800/30">Per Pcs (Pakaian / Item)</span>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (empty($grouped_services['satuan'])): ?>
                <p class="text-slate-500 text-sm">Tidak ada layanan satuan saat ini.</p>
            <?php else: ?>
                <?php foreach ($grouped_services['satuan'] as $service): ?>
                    <div class="cyber-glass rounded-3xl overflow-hidden flex flex-col justify-between hover:border-indigo-500/30 hover:-translate-y-1 transition-all duration-300">
                        <div class="p-8">
                            <div class="flex justify-between items-start mb-6">
                                <span class="text-4xl filter drop-shadow-md"><?= get_service_icon($service['name']) ?></span>
                                <span class="px-2.5 py-0.5 text-[10px] font-extrabold bg-indigo-950 text-indigo-400 border border-indigo-800/30 rounded-md uppercase tracking-wider">Satuan</span>
                            </div>
                            <h3 class="text-lg font-bold text-white mb-2"><?= sanitize($service['name']) ?></h3>
                            <p class="text-slate-400 text-xs leading-relaxed mb-6 min-h-[36px]"><?= sanitize($service['description']) ?></p>
                            <div class="text-2xl font-black text-indigo-400"><?= format_rupiah($service['price']) ?><span class="text-xs font-normal text-slate-500"> / <?= $service['unit'] ?></span></div>
                        </div>
                        
                        <!-- Add to Cart Form -->
                        <div class="p-6 bg-slate-950/40 border-t border-slate-900">
                            <form action="catalog.php" method="POST" class="flex gap-3">
                                <input type="hidden" name="action" value="add_to_cart">
                                <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                                
                                <div class="w-1/3 flex items-center border border-slate-800 bg-slate-950/80 rounded-xl overflow-hidden focus-within:border-indigo-500/50 transition-colors">
                                    <input type="number" name="qty" min="1" step="1" value="1" required class="w-full py-2.5 text-center font-bold text-slate-200 bg-transparent border-none outline-none focus:ring-0 text-sm">
                                </div>
                                
                                <button type="submit" class="w-2/3 py-3 bg-indigo-600 hover:bg-indigo-700 hover:shadow-indigo-500/30 hover:shadow-lg active:scale-95 text-white text-xs font-bold rounded-xl shadow-md flex items-center justify-center gap-1.5 transition-all">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Tambah Item
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once 'footer.php';
?>
