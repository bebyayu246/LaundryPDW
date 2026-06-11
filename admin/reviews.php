<?php
require_once 'header.php';

// Fetch Satisfaction Metrics
$average_rating = 0.0;
$total_reviews = 0;
$rating_distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

try {
    // 1. Count reviews & average
    $stmt = $pdo->query("SELECT COUNT(*) as cnt, AVG(rating) as avg_r FROM reviews");
    $res = $stmt->fetch();
    $total_reviews = (int)$res['cnt'];
    $average_rating = $res['avg_r'] !== null ? round((float)$res['avg_r'], 1) : 0.0;
    
    // 2. Rating distribution counts
    $stmt_dist = $pdo->query("SELECT rating, COUNT(*) as qty FROM reviews GROUP BY rating");
    $distributions = $stmt_dist->fetchAll();
    foreach ($distributions as $dist) {
        $rating_distribution[(int)$dist['rating']] = (int)$dist['qty'];
    }
} catch (PDOException $e) {
    die("Metrics query failed: " . $e->getMessage());
}

// Fetch Reviews Feed
$reviews_feed = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, o.customer_name, o.speed, o.created_at as order_date 
        FROM reviews r
        JOIN orders o ON r.order_id = o.id
        ORDER BY r.created_at DESC
    ");
    $reviews_feed = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Reviews feed query failed: " . $e->getMessage());
}
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
    
    <!-- Left Column: Metrics Summary -->
    <div class="space-y-6">
        <div class="bg-white border border-slate-200/80 p-8 rounded-3xl shadow-sm space-y-6">
            <h3 class="text-xs font-extrabold text-slate-800 font-mono uppercase tracking-wider border-b border-slate-100 pb-4">Satisfaction // Metrics</h3>
            
            <div class="text-center py-6 border-b border-slate-200/60 bg-slate-50/50 rounded-2xl p-4">
                <p class="text-5xl font-black text-slate-900 font-mono tracking-tighter"><?= $average_rating ?></p>
                <div class="flex justify-center text-amber-400 gap-1.5 mt-3 text-lg drop-shadow-[0_2px_4px_rgba(251,191,36,0.15)]">
                    <?php 
                        $floor_stars = floor($average_rating);
                        for ($i = 0; $i < 5; $i++) {
                            echo ($i < $floor_stars) ? '★' : '☆';
                        }
                    ?>
                </div>
                <p class="text-[10px] text-slate-400 font-mono mt-3 uppercase tracking-wide">Calculated from <?= $total_reviews ?> Reviews</p>
            </div>
            
            <!-- Distribution Bars -->
            <div class="space-y-3.5">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <?php 
                        $percentage = ($total_reviews > 0) ? round(($rating_distribution[$i] / $total_reviews) * 100) : 0;
                    ?>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="w-14 text-slate-500 font-mono text-right text-[10px]"><?= $i ?> Stars</span>
                        <div class="flex-grow h-2.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-400 rounded-full" style="width: <?= $percentage ?>%"></div>
                        </div>
                        <span class="w-14 text-slate-400 font-mono text-right text-[10px] font-bold"><?= $rating_distribution[$i] ?> (<?= $percentage ?>%)</span>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Reviews Feed -->
    <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-3xl shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-base font-extrabold text-slate-900">Umpan Balik Masuk</h2>
            <p class="text-xs text-slate-500 mt-1 font-medium font-mono uppercase">[ SYS_FEEDBACK_LOGS // ACTIVE ]</p>
        </div>

        <div class="divide-y divide-slate-105">
            <?php if (empty($reviews_feed)): ?>
                <div class="p-8 text-center text-slate-400 font-medium italic font-mono">[BELUM ADA ULASAN DARI PELANGGAN]</div>
            <?php else: ?>
                <?php foreach ($reviews_feed as $rev): ?>
                    <div class="p-8 space-y-4 hover:bg-slate-50/20 transition-colors">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm"><?= sanitize($rev['customer_name']) ?></h4>
                                <span class="text-xs text-slate-500 font-mono">ORDER NODE: 
                                    <a href="orders.php?edit_id=<?= $rev['order_id'] ?>" class="text-sky-600 font-bold hover:underline">
                                        <?= $rev['order_id'] ?>
                                    </a> 
                                    (Layanan <?= ucfirst($rev['speed']) ?>)
                                </span>
                            </div>
                            <span class="text-[10px] text-slate-400 font-mono uppercase"><?= date('d M Y, H:i', strtotime($rev['created_at'])) ?></span>
                        </div>
                        
                        <div class="flex items-center gap-4">
                            <div class="flex text-amber-400 gap-0.5 text-xs">
                                <?php for ($i = 0; $i < 5; $i++): ?>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 <?= $i < $rev['rating'] ? 'fill-current' : 'text-slate-205' ?>" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <p class="text-slate-700 text-sm italic leading-relaxed bg-slate-50 p-4 border border-slate-100 rounded-2xl">
                            "<?= sanitize($rev['review_text']) ?>"
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php
require_once 'footer.php';
?>
