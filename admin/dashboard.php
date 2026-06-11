<?php
require_once 'header.php';

// Fetch Statistics
try {
    // 1. Total Orders
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $total_orders = $stmt->fetchColumn();

    // 2. Pending Payment Approval
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status = 'pending'");
    $pending_payments = $stmt->fetchColumn();

    // 3. Active Washing (Sedang Dicuci or Dijemur)
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Sedang Dicuci', 'Dijemur')");
    $active_washing = $stmt->fetchColumn();

    // 4. Total Revenue (Approved orders only, taking real_total if available, else estimated_total)
    $stmt = $pdo->query("
        SELECT SUM(COALESCE(real_total, estimated_total)) 
        FROM orders 
        WHERE payment_status = 'approved'
    ");
    $total_revenue = $stmt->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    die("Statistics query failed: " . $e->getMessage());
}

// Fetch Queue sorted by Urgency (Express first, then newest)
$recent_orders = [];
try {
    $stmt = $pdo->query("
        SELECT * FROM orders 
        WHERE status != 'Sudah Diambil'
        ORDER BY 
            CASE WHEN speed = 'express' AND status != 'Selesai & Siap Diambil' THEN 1 ELSE 2 END ASC, 
            created_at DESC 
        LIMIT 10
    ");
    $recent_orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Queue query failed: " . $e->getMessage());
}

// Calculate Shop Load Capacity
$max_capacity = 25; // Max concurrent laundry load capacity
$load_percentage = min(100, round(($active_washing / $max_capacity) * 100));
?>

<!-- Stat Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
    <!-- Stat 1 -->
    <div class="bg-white border border-slate-200/60 p-6 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.015)] flex items-center gap-5 group hover:border-sky-500/30 transition-all duration-300">
        <div class="p-3.5 bg-sky-50 text-sky-600 rounded-2xl text-xl shadow-sm group-hover:scale-105 transition-transform">📋</div>
        <div>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-mono">Total Orders</p>
            <p class="text-2xl font-black text-slate-800 mt-1 font-mono tracking-tight"><?= $total_orders ?></p>
        </div>
    </div>
    
    <!-- Stat 2 -->
    <div class="bg-white border border-slate-200/60 p-6 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.015)] flex items-center gap-5 group hover:border-amber-500/30 transition-all duration-300">
        <div class="p-3.5 bg-amber-50 text-amber-600 rounded-2xl text-xl shadow-sm group-hover:scale-105 transition-transform">💸</div>
        <div>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-mono">Pending Verify</p>
            <p class="text-2xl font-black text-slate-800 mt-1 font-mono tracking-tight"><?= $pending_payments ?></p>
        </div>
    </div>

    <!-- Stat 3 -->
    <div class="bg-white border border-slate-200/60 p-6 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.015)] flex items-center gap-5 group hover:border-blue-500/30 transition-all duration-300">
        <div class="p-3.5 bg-blue-50 text-blue-600 rounded-2xl text-xl shadow-sm group-hover:scale-105 transition-transform">🔄</div>
        <div>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-mono">Active Wash</p>
            <p class="text-2xl font-black text-slate-800 mt-1 font-mono tracking-tight"><?= $active_washing ?></p>
        </div>
    </div>

    <!-- Stat 4 -->
    <div class="bg-white border border-slate-200/60 p-6 rounded-2xl shadow-[0_4px_20px_rgba(0,0,0,0.015)] flex items-center gap-5 group hover:border-emerald-500/30 transition-all duration-300">
        <div class="p-3.5 bg-emerald-50 text-emerald-600 rounded-2xl text-xl shadow-sm group-hover:scale-105 transition-transform">💰</div>
        <div>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-mono">Net Earnings</p>
            <p class="text-xl font-black text-emerald-600 mt-1 font-mono tracking-tight"><?= format_rupiah($total_revenue) ?></p>
        </div>
    </div>
</div>

<!-- Main Split Screen Panel -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
    
    <!-- Left Column (2/3 width): Order Active Queue -->
    <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Antrean Aktif Prioritas</h2>
                <p class="text-xs text-slate-500 mt-1 font-medium">Urutan antrean diurutkan berdasarkan urgensi kecepatan layanan.</p>
            </div>
            <a href="orders.php" class="px-4 py-2 border border-slate-200 text-xs font-bold text-slate-650 hover:bg-slate-50 rounded-xl transition-all">
                Kelola Semua
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-[10px] uppercase font-bold text-slate-400 tracking-wider bg-slate-50/30">
                        <th class="py-4 px-6 font-mono">ID Nota</th>
                        <th class="py-4 px-6">Pelanggan</th>
                        <th class="py-4 px-6">Kecepatan</th>
                        <th class="py-4 px-6">Timbangan</th>
                        <th class="py-4 px-6">Total Harga</th>
                        <th class="py-4 px-6">Pembayaran</th>
                        <th class="py-4 px-6">Status Cucian</th>
                        <th class="py-4 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (empty($recent_orders)): ?>
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400 font-medium italic font-mono">[TIDAK ADA ANTREAN AKTIF]</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $ord): ?>
                            <!-- Mild row highlight for express status -->
                            <tr class="hover:bg-slate-50/30 transition-all duration-150 <?= ($ord['speed'] === 'express' && $ord['status'] !== 'Selesai & Siap Diambil') ? 'bg-amber-50/35 border-l-2 border-l-amber-500/80' : '' ?>">
                                <td class="py-4 px-6 font-bold text-slate-900 font-mono"><?= $ord['id'] ?></td>
                                <td class="py-4 px-6">
                                    <div class="font-bold text-slate-800 text-xs"><?= sanitize($ord['customer_name']) ?></div>
                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $ord['customer_whatsapp']) ?>" target="_blank" class="text-[10px] text-sky-600 font-mono mt-0.5 hover:underline flex items-center gap-1">
                                        💬 <?= sanitize($ord['customer_whatsapp']) ?>
                                    </a>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if ($ord['speed'] === 'express'): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-700 border border-amber-200 font-mono uppercase">
                                            ⚡ Express
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[9px] font-bold bg-slate-50 text-slate-500 border border-slate-200 font-mono uppercase">
                                            Regular
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 font-bold text-slate-700 font-mono text-xs">
                                    <?= $ord['real_weight'] !== null ? $ord['real_weight'] . ' kg' : '<span class="text-[10px] text-slate-400 font-normal italic">Belum timbang</span>' ?>
                                </td>
                                <td class="py-4 px-6 font-black text-slate-800 font-mono text-xs">
                                    <?= $ord['real_total'] !== null ? format_rupiah($ord['real_total']) : format_rupiah($ord['estimated_total']) ?>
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
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wide font-mono <?php
                                        if ($ord['status'] === 'Antrean') echo 'bg-slate-100 text-slate-500 border border-slate-200';
                                        elseif ($ord['status'] === 'Sedang Dicuci') echo 'bg-blue-50 text-blue-700 border border-blue-200';
                                        elseif ($ord['status'] === 'Dijemur') echo 'bg-purple-50 text-purple-700 border border-purple-200';
                                        elseif ($ord['status'] === 'Selesai & Siap Diambil') echo 'bg-emerald-50 text-emerald-700 border border-emerald-200';
                                        else echo 'bg-slate-100 text-slate-500 border border-slate-200';
                                    ?>">
                                        <?= $ord['status'] ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <a href="orders.php?edit_id=<?= $ord['id'] ?>" class="px-3 py-1.5 bg-sky-500 hover:bg-sky-600 text-white font-extrabold text-[10px] rounded-lg shadow-sm transition-all duration-200 uppercase font-mono tracking-wider">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Column (1/3 width): Telemetry & Live Load Capacity -->
    <div class="space-y-8">
        
        <!-- Live Telemetry Card -->
        <div class="bg-white border border-slate-200/80 p-8 rounded-3xl shadow-sm space-y-6">
            <div class="flex justify-between items-center border-b border-slate-100 pb-4">
                <h3 class="text-xs font-extrabold text-slate-800 font-mono uppercase tracking-wider">Telemetry // Shop load</h3>
                <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9px] font-bold font-mono rounded-md uppercase">LIVE</span>
            </div>

            <!-- Capacity SVG Ring Widget -->
            <div class="flex flex-col items-center justify-center py-2 space-y-4">
                <div class="relative flex items-center justify-center">
                    <svg class="w-32 h-32" viewBox="0 0 36 36">
                        <!-- BG circle -->
                        <path class="text-slate-100" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <!-- Value Circle -->
                        <path class="text-sky-500 transition-all duration-1000" stroke-dasharray="<?= $load_percentage ?>, 100" stroke-width="3" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <!-- Text inside ring -->
                    <div class="absolute text-center">
                        <span class="text-2xl font-black text-slate-850 font-mono tracking-tighter"><?= $load_percentage ?>%</span>
                        <p class="text-[9px] text-slate-400 font-mono uppercase tracking-wider mt-0.5">Capacity</p>
                    </div>
                </div>
                <div class="text-center space-y-1">
                    <p class="text-xs font-bold text-slate-700">Beban Kerja Toko</p>
                    <p class="text-[10px] text-slate-500 font-mono"><?= $active_washing ?> dari <?= $max_capacity ?> Slot Timbangan Maksimal</p>
                </div>
            </div>

            <!-- Telemetry Parameters list -->
            <div class="border-t border-slate-100 pt-4 space-y-3.5 text-xs font-mono">
                <div class="flex justify-between items-center">
                    <span class="text-slate-450 uppercase text-[10px]">Express surcharge</span>
                    <span class="font-bold text-amber-600">+<?= EXPRESS_MARKUP_PERCENT ?>%</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-450 uppercase text-[10px]">Perfume fee</span>
                    <span class="font-bold text-slate-700"><?= format_rupiah(2000) ?></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-450 uppercase text-[10px]">Status core</span>
                    <span class="px-2 py-0.5 bg-slate-50 border border-slate-200 text-sky-600 text-[9px] rounded font-bold uppercase">SYSTEM_OK</span>
                </div>
            </div>
        </div>

        <!-- Telemetry: Active Machines status -->
        <div class="bg-white border border-slate-200/80 p-8 rounded-3xl shadow-sm space-y-6">
            <h3 class="text-xs font-extrabold text-slate-800 font-mono uppercase tracking-wider border-b border-slate-100 pb-4">Machine // Telemetry</h3>
            
            <div class="space-y-4">
                <!-- Machine #1 (Simulated Active) -->
                <div class="flex items-center justify-between border border-slate-100 p-3 rounded-xl bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <!-- Spinning loader representing machine drum -->
                        <div class="w-8 h-8 rounded-full border border-dashed border-sky-400/80 animate-spin-slow flex items-center justify-center">
                            <span class="w-3.5 h-3.5 rounded-full bg-sky-500/10 animate-ping"></span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Washing Machine #1</p>
                            <p class="text-[9px] text-slate-550 font-mono uppercase">Heavy load // active</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-sky-600 font-mono">75%</span>
                </div>

                <!-- Machine #2 (Simulated Active) -->
                <div class="flex items-center justify-between border border-slate-100 p-3 rounded-xl bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full border border-dashed border-indigo-400/80 animate-spin-slow flex items-center justify-center">
                            <span class="w-3.5 h-3.5 rounded-full bg-indigo-500/10 animate-pulse"></span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Tumbler Dryer #2</p>
                            <p class="text-[9px] text-slate-550 font-mono uppercase">Medium load // active</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-indigo-600 font-mono">40%</span>
                </div>

                <!-- Machine #3 (Simulated Idle) -->
                <div class="flex items-center justify-between border border-slate-100 p-3 rounded-xl bg-slate-50/50">
                    <div class="flex items-center gap-3 text-slate-400">
                        <div class="w-8 h-8 rounded-full border border-dashed border-slate-200 flex items-center justify-center">
                            <span class="w-2.5 h-2.5 rounded-full bg-slate-200"></span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-400">Iron Station #3</p>
                            <p class="text-[9px] text-slate-450 font-mono uppercase">Standby // idle</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-slate-400 font-mono">0%</span>
                </div>
            </div>
        </div>

    </div>
</div>

<?php
require_once 'footer.php';
?>
