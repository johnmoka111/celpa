<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['logistique']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalItems    = $db->query("SELECT COUNT(*) FROM inventory")->fetchColumn();
$lowStock      = $db->query("SELECT COUNT(*) FROM inventory WHERE status IN ('low','out_of_stock')")->fetchColumn();
$myReqs        = $db->query("SELECT COUNT(*) FROM requisitions WHERE requester_id=".$_SESSION['user_id'])->fetchColumn();
$pendingReqs   = $db->query("SELECT COUNT(*) FROM requisitions WHERE status='pending'")->fetchColumn();

$stockAlerts = $db->query("SELECT * FROM inventory WHERE status IN ('low','out_of_stock','damaged') ORDER BY status ASC LIMIT 6")->fetchAll();
$recentReqs  = $db->query("SELECT r.*, u.full_name as requester, cu.symbol FROM requisitions r JOIN users u ON r.requester_id=u.id JOIN currencies cu ON r.currency_id=cu.id ORDER BY r.created_at DESC LIMIT 6")->fetchAll();

$pageTitle = "Tableau de Bord — Logistique";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome -->
    <div class="relative overflow-hidden bg-gradient-to-r from-amber-500 to-orange-600 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-amber-200 mb-2">Logistique & Stock</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-amber-100 font-medium mt-2">Responsable Logistique — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="inventory.php" class="px-6 py-3 bg-white text-amber-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-boxes mr-2"></i>Gérer le Stock
                </a>
                <a href="requisitions.php" class="px-6 py-3 bg-white/20 border border-white/30 text-white font-black rounded-2xl text-sm hover:bg-white/30 transition-all">
                    <i class="fas fa-plus mr-2"></i>Nouvelle demande
                </a>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <?php $stats = [
            ['label'=>'Articles en Stock', 'value'=>$totalItems, 'icon'=>'fa-boxes', 'color'=>'amber'],
            ['label'=>'Alertes Stock', 'value'=>$lowStock, 'icon'=>'fa-exclamation-triangle', 'color'=>'red'],
            ['label'=>'Mes Demandes', 'value'=>$myReqs, 'icon'=>'fa-file-alt', 'color'=>'indigo'],
            ['label'=>'Demandes Pendantes', 'value'=>$pendingReqs, 'icon'=>'fa-clock', 'color'=>'slate'],
        ];
        foreach($stats as $s): ?>
        <div class="bg-white dark:bg-slate-900 p-6 rounded-[32px] border border-slate-100 dark:border-slate-800 shadow-sm hover:shadow-xl transition-all">
            <div class="w-12 h-12 bg-<?php echo $s['color']; ?>-50 dark:bg-<?php echo $s['color']; ?>-900/30 text-<?php echo $s['color']; ?>-600 rounded-2xl flex items-center justify-center text-lg mb-4">
                <i class="fas <?php echo $s['icon']; ?>"></i>
            </div>
            <p class="text-3xl font-black text-slate-900 dark:text-white"><?php echo $s['value']; ?></p>
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1"><?php echo $s['label']; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        <!-- Stock Alerts -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex items-center gap-3">
                <div class="w-8 h-8 bg-red-100 text-red-500 rounded-xl flex items-center justify-center text-sm"><i class="fas fa-exclamation-triangle"></i></div>
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Alertes Stock</h2>
            </div>
            <?php if(empty($stockAlerts)): ?>
            <div class="p-16 text-center text-slate-400">
                <i class="fas fa-check-circle text-4xl mb-4 block text-emerald-300"></i>
                <p class="font-bold">Stock en bon état !</p>
            </div>
            <?php else: ?>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($stockAlerts as $item): 
                    $sc = ['low'=>'amber','out_of_stock'=>'red','damaged'=>'slate','available'=>'emerald'];
                    $color = $sc[$item['status']] ?? 'slate';
                ?>
                <div class="flex items-center justify-between px-8 py-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/50">
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($item['item_name']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400"><?php echo $item['category']; ?> • <?php echo $item['quantity']; ?> <?php echo $item['unit']; ?></p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-600">
                        <?php echo str_replace('_',' ',$item['status']); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recent Requisitions -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">États de Besoin Récents</h2>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($recentReqs as $r): 
                    $statusMap = ['pending'=>['amber','En attente'],'approved_logistics'=>['sky','Log. OK'],'approved_treasury'=>['indigo','Trés. OK'],'paid'=>['emerald','Payé'],'rejected'=>['red','Rejeté'],'delivered'=>['slate','Livré']];
                    [$sc,$sl] = $statusMap[$r['status']] ?? ['slate',$r['status']];
                ?>
                <div class="flex items-center justify-between px-8 py-4">
                    <div>
                        <p class="text-xs font-black text-slate-900 dark:text-white"><?php echo Helpers::e($r['title']); ?></p>
                        <p class="text-[9px] text-slate-400 font-bold"><?php echo date('d/m/Y', strtotime($r['created_at'])); ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="text-xs font-black text-slate-700 dark:text-slate-300"><?php echo number_format($r['estimated_cost'],0,'.',' '); ?> <?php echo $r['symbol']; ?></p>
                        <span class="px-2 py-1 rounded-full text-[8px] font-black uppercase bg-<?php echo $sc; ?>-100 text-<?php echo $sc; ?>-600"><?php echo $sl; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php'; ?>
