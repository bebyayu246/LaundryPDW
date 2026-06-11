<?php
require_once __DIR__ . '/../config.php';
require_admin_login();

$edit_service = null;
$action_label = 'Tambah Layanan Baru';

// 1. Handle GET Edit Request
if (isset($_GET['edit_id'])) {
    $edit_id = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_service = $stmt->fetch();
        if ($edit_service) {
            $action_label = 'Ubah Layanan: ' . sanitize($edit_service['name']);
        }
    }
}

// 2. Handle GET Delete Request
if (isset($_GET['delete_id'])) {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_VALIDATE_INT);
    if ($delete_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$delete_id]);
            set_flash_message('success', 'Layanan berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash_message('error', 'Gagal menghapus layanan: ' . $e->getMessage());
        }
        header("Location: services.php");
        exit;
    }
}

// 3. Handle POST Create/Update Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    $name = sanitize(filter_input(INPUT_POST, 'name', FILTER_DEFAULT));
    $category = sanitize(filter_input(INPUT_POST, 'category', FILTER_DEFAULT));
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $unit = sanitize(filter_input(INPUT_POST, 'unit', FILTER_DEFAULT));
    $description = sanitize(filter_input(INPUT_POST, 'description', FILTER_DEFAULT));

    if (!empty($name) && !empty($category) && $price !== false && !empty($unit)) {
        if ($service_id) {
            // Update
            try {
                $stmt = $pdo->prepare("
                    UPDATE services 
                    SET name = ?, category = ?, price = ?, unit = ?, description = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $category, $price, $unit, $description, $service_id]);
                set_flash_message('success', 'Layanan "' . $name . '" berhasil diperbarui!');
            } catch (PDOException $e) {
                set_flash_message('error', 'Gagal memperbarui layanan: ' . $e->getMessage());
            }
        } else {
            // Create
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO services (name, category, price, unit, description) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $category, $price, $unit, $description]);
                set_flash_message('success', 'Layanan baru "' . $name . '" berhasil ditambahkan!');
            } catch (PDOException $e) {
                set_flash_message('error', 'Gagal menambah layanan: ' . $e->getMessage());
            }
        }
        header("Location: services.php");
        exit;
    } else {
        set_flash_message('error', 'Harap isi seluruh kolom form dengan benar.');
    }
}

require_once 'header.php';

// Fetch all services to list
$all_services = [];
try {
    $stmt = $pdo->query("SELECT * FROM services ORDER BY category ASC, name ASC");
    $all_services = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
    
    <!-- Left Column: Services List Table -->
    <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-base font-extrabold text-slate-900">Daftar Menu Layanan</h2>
            <p class="text-xs text-slate-500 mt-1 font-medium font-mono uppercase">[ SYS_SERVICE_DB // SECURE ]</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] uppercase font-bold text-slate-450 tracking-wider bg-slate-50/30">
                        <th class="py-4 px-6 font-mono">Nama Layanan</th>
                        <th class="py-4 px-6 font-mono">Kategori</th>
                        <th class="py-4 px-6 font-mono">Harga Unit</th>
                        <th class="py-4 px-6 font-mono">Satuan</th>
                        <th class="py-4 px-6 text-center font-mono">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($all_services)): ?>
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 font-medium italic font-mono">[BELUM ADA LAYANAN TERDAFTAR]</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($all_services as $service): ?>
                            <tr class="hover:bg-slate-50/20 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-800"><?= sanitize($service['name']) ?></div>
                                    <div class="text-xs text-slate-450 mt-0.5 max-w-sm truncate"><?= sanitize($service['description']) ?></div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex px-2.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider font-mono border <?= ($service['category'] == 'kiloan') ? 'bg-cyan-50 border-cyan-200 text-cyan-700' : 'bg-indigo-50 border-indigo-200 text-indigo-700' ?>">
                                        <?= $service['category'] ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 font-bold text-slate-950 font-mono"><?= format_rupiah($service['price']) ?></td>
                                <td class="py-4 px-6 text-slate-500 font-mono text-xs">/ <?= $service['unit'] ?></td>
                                <td class="py-4 px-6 text-center font-mono space-x-3">
                                    <a href="services.php?edit_id=<?= $service['id'] ?>" class="text-xs font-bold text-sky-600 hover:text-sky-850 transition-colors">[EDIT]</a>
                                    <a href="services.php?delete_id=<?= $service['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus layanan <?= sanitize($service['name']) ?>?')" class="text-xs font-bold text-rose-650 hover:text-rose-850 transition-colors">[DELETE]</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Column: Add / Edit Form -->
    <div class="bg-white border border-slate-200/80 p-8 rounded-3xl shadow-sm space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <span class="px-2 py-0.5 bg-sky-50 text-sky-700 border border-sky-200 text-[9px] font-bold font-mono rounded-md uppercase">Service Form</span>
            <h2 class="text-lg font-extrabold text-slate-900 mt-3 leading-tight"><?= $action_label ?></h2>
            <p class="text-[10px] text-slate-400 font-mono mt-0.5 uppercase">INSERT_NODE // UPDATE_NODE</p>
        </div>
        
        <form action="services.php" method="POST" class="space-y-5">
            <?php if ($edit_service): ?>
                <input type="hidden" name="service_id" value="<?= $edit_service['id'] ?>">
            <?php endif; ?>
            
            <div>
                <label for="name" class="block text-[10px] font-bold text-slate-450 uppercase tracking-wider mb-2 font-mono">Nama Layanan</label>
                <input type="text" id="name" name="name" required value="<?= $edit_service ? sanitize($edit_service['name']) : '' ?>" placeholder="Contoh: Cuci Karpet Premium" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm text-slate-800 focus:border-sky-500 focus:ring-1 focus:ring-sky-500/20 outline-none transition-all placeholder-slate-400">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="category" class="block text-[10px] font-bold text-slate-450 uppercase tracking-wider mb-2 font-mono">Kategori</label>
                    <select id="category" name="category" required class="w-full px-4 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl text-sm focus:border-sky-500 outline-none">
                        <option value="kiloan" <?= ($edit_service && $edit_service['category'] == 'kiloan') ? 'selected' : '' ?>>Kiloan</option>
                        <option value="satuan" <?= ($edit_service && $edit_service['category'] == 'satuan') ? 'selected' : '' ?>>Satuan</option>
                    </select>
                </div>
                <div>
                    <label for="unit" class="block text-[10px] font-bold text-slate-450 uppercase tracking-wider mb-2 font-mono">Satuan Tarif</label>
                    <select id="unit" name="unit" required class="w-full px-4 py-3 bg-white border border-slate-200 text-slate-700 rounded-xl text-sm focus:border-sky-500 outline-none">
                        <option value="kg" <?= ($edit_service && $edit_service['unit'] == 'kg') ? 'selected' : '' ?>>Kg (Kilogram)</option>
                        <option value="pcs" <?= ($edit_service && $edit_service['unit'] == 'pcs') ? 'selected' : '' ?>>Pcs (Satuan)</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="price" class="block text-[10px] font-bold text-slate-450 uppercase tracking-wider mb-2 font-mono">Harga Per Satuan (Rp)</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 font-mono text-xs">Rp</span>
                    <input type="number" id="price" name="price" required value="<?= $edit_service ? (int)$edit_service['price'] : '' ?>" placeholder="Contoh: 15000" class="w-full pl-10 pr-4 py-3 bg-white border border-slate-200 rounded-xl text-sm text-slate-800 focus:border-sky-500 focus:ring-1 focus:ring-sky-500/20 outline-none transition-all placeholder-slate-400 font-mono">
                </div>
            </div>

            <div>
                <label for="description" class="block text-[10px] font-bold text-slate-450 uppercase tracking-wider mb-2 font-mono">Deskripsi Layanan</label>
                <textarea id="description" name="description" rows="3" placeholder="Jelaskan secara singkat mengenai paket cuci ini..." class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm text-slate-800 focus:border-sky-500 focus:ring-1 focus:ring-sky-500/20 outline-none transition-all placeholder-slate-400"><?= $edit_service ? sanitize($edit_service['description']) : '' ?></textarea>
            </div>
            
            <div class="pt-4 flex gap-3">
                <button type="submit" class="flex-grow py-3.5 gradient-btn text-white font-extrabold text-xs tracking-wider uppercase rounded-xl shadow-md font-mono">
                    Commit Changes
                </button>
                <?php if ($edit_service): ?>
                    <a href="services.php" class="px-4 py-3.5 border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800 text-xs font-bold font-mono rounded-xl transition-all flex items-center justify-center">
                        CANCEL
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

</div>

<?php
require_once 'footer.php';
?>
