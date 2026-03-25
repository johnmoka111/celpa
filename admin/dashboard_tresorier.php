<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['tresorier']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalContributions = $db->query("SELECT COUNT(*) FROM cosej_contributions WHERE status='validated'")->fetchColumn();
$pendingContributions = $db->query("SELECT COUNT(*) FROM cosej_contributions WHERE status='pending'")->fetchColumn();
$totalUnits   = $db->query("SELECT COALESCE(SUM(units),0) FROM cosej_contributions WHERE status='validated'")->fetchColumn();
$pendingReqs  = $db->query("SELECT COUNT(*) FROM requisitions WHERE status='approved_logistics'")->fetchColumn();

$recentContrib = $db->query("
    SELECT c.*, m.full_name as member_name, m.matricule, cu.symbol, cu.code as currency_code
    FROM cosej_contributions c
    JOIN members m ON c.member_id = m.id
    JOIN currencies cu ON c.currency_id = cu.id
    ORDER BY c.created_at DESC LIMIT 6
")->fetchAll();

$pendingReqList = $db->query("
    SELECT r.*, u.full_name as requester, cu.symbol, cu.code as currency_code
    FROM requisitions r
    JOIN users u ON r.requester_id = u.id
    JOIN currencies cu ON r.currency_id = cu.id
    WHERE r.status='approved_logistics'
    ORDER BY r.created_at DESC LIMIT 5
")->fetchAll();

$pageTitle = "Tableau de Bord — Trésorerie";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome -->
    <div class="relative overflow-hidden bg-gradient-to-r from-emerald-600 to-teal-700 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-emerald-200 mb-2">Espace</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-emerald-200 font-medium mt-2">Trésorier — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="cosej.php" class="px-6 py-3 bg-white text-emerald-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-book-open mr-2"></i>Livrets COSE-J
                </a>
                <?php if($pendingReqs > 0): ?>
                <a href="requisitions.php" class="px-6 py-3 bg-amber-400 text-amber-900 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo $pendingReqs; ?> Budget(s) en attente
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <?php $stats = [
            ['label'=>'Versements Validés', 'value'=>$totalContributions, 'icon'=>'fa-check-double', 'color'=>'emerald'],
            ['label'=>'En Attente Valid.', 'value'=>$pendingContributions, 'icon'=>'fa-clock', 'color'=>'amber'],
            ['label'=>'Total Unités COSE-J', 'value'=>number_format($totalUnits), 'icon'=>'fa-coins', 'color'=>'teal'],
            ['label'=>'Budgets à Valider', 'value'=>$pendingReqs, 'icon'=>'fa-file-signature', 'color'=>'rose'],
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
        <!-- Recent Contributions -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Derniers Versements COSE-J</h2>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($recentContrib as $c): ?>
                <div class="flex items-center justify-between px-8 py-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all">
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($c['member_name']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400"><?php echo $c['matricule']; ?> • <?php echo date('d/m/Y', strtotime($c['contribution_date'])); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-black text-emerald-600"><?php echo $c['units']; ?> <span class="text-xs text-slate-400">U</span></p>
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase <?php echo $c['status']==='validated' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-500'; ?>">
                            <?php echo $c['status']; ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Pending Budget Approvals -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Budgets à Approuver</h2>
            </div>
            <?php if(empty($pendingReqList)): ?>
            <div class="p-16 text-center text-slate-400">
                <i class="fas fa-check-circle text-4xl mb-4 block text-emerald-300"></i>
                <p class="font-bold">Aucun budget en attente !</p>
            </div>
            <?php else: ?>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($pendingReqList as $r): ?>
                <div class="flex items-center justify-between px-8 py-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all">
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($r['title']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400">Par <?php echo Helpers::e($r['requester']); ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="text-sm font-black text-amber-600"><?php echo number_format($r['estimated_cost'],0,'.',' '); ?> <?php echo $r['symbol']; ?></p>
                        <form method="POST" action="requisitions.php">
                            <input type="hidden" name="requisition_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="status" value="approved_treasury">
                            <button name="update_status" class="px-4 py-2 bg-emerald-600 text-white text-[9px] font-black uppercase rounded-xl hover:bg-emerald-700 transition-all">
                                Approuver
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php'; ?>
