<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['caissier']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalIncome  = $db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='income' AND currency_id=(SELECT id FROM currencies WHERE code='CDF')")->fetchColumn();
$totalExpense = $db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type='expense' AND currency_id=(SELECT id FROM currencies WHERE code='CDF')")->fetchColumn();
$balance      = $totalIncome - $totalExpense;
$todayTx      = $db->query("SELECT COUNT(*) FROM transactions WHERE DATE(created_at)=CURDATE()")->fetchColumn();
$pendingPay   = $db->query("SELECT COUNT(*) FROM requisitions WHERE status='approved_treasury'")->fetchColumn();

$recentTx = $db->query("
    SELECT t.*, cu.symbol, cu.code as currency_code, u.full_name as recorder_name
    FROM transactions t
    JOIN currencies cu ON t.currency_id = cu.id
    JOIN users u ON t.recorded_by = u.id
    ORDER BY t.created_at DESC LIMIT 8
")->fetchAll();

$pendingPayList = $db->query("
    SELECT r.*, u.full_name as requester, cu.symbol
    FROM requisitions r
    JOIN users u ON r.requester_id = u.id
    JOIN currencies cu ON r.currency_id = cu.id
    WHERE r.status='approved_treasury'
    ORDER BY r.created_at ASC LIMIT 5
")->fetchAll();

$pageTitle = "Tableau de Bord — Caisse";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome -->
    <div class="relative overflow-hidden bg-gradient-to-r from-teal-600 to-cyan-700 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-teal-200 mb-2">Gestion Caisse</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-teal-200 font-medium mt-2">Caissier — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="finance.php" class="px-6 py-3 bg-white text-teal-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-plus mr-2"></i>Nouvelle Transaction
                </a>
                <?php if($pendingPay > 0): ?>
                <a href="requisitions.php" class="px-6 py-3 bg-amber-400 text-amber-900 font-black rounded-2xl text-sm hover:scale-105 transition-all">
                    <i class="fas fa-money-bill-wave mr-2"></i><?php echo $pendingPay; ?> Paiement(s) à effectuer
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Balance Banner -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-emerald-600 text-white p-8 rounded-[32px] shadow-xl shadow-emerald-200 dark:shadow-none">
            <p class="text-[10px] font-black uppercase tracking-widest text-emerald-200 mb-3">Recettes Totales (CDF)</p>
            <p class="text-3xl font-black"><?php echo number_format($totalIncome, 0, '.', ' '); ?> FC</p>
        </div>
        <div class="bg-red-500 text-white p-8 rounded-[32px] shadow-xl shadow-red-200 dark:shadow-none">
            <p class="text-[10px] font-black uppercase tracking-widest text-red-200 mb-3">Dépenses Totales (CDF)</p>
            <p class="text-3xl font-black"><?php echo number_format($totalExpense, 0, '.', ' '); ?> FC</p>
        </div>
        <div class="bg-slate-900 text-white p-8 rounded-[32px] shadow-xl">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3">Solde Net</p>
            <p class="text-3xl font-black <?php echo $balance >= 0 ? 'text-emerald-400' : 'text-red-400'; ?>">
                <?php echo number_format($balance, 0, '.', ' '); ?> FC
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
        <!-- Recent Transactions -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex justify-between items-center">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Transactions Récentes</h2>
                <a href="finance.php" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest">Toutes →</a>
            </div>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($recentTx as $t): ?>
                <div class="flex items-center justify-between px-8 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center <?php echo $t['type']==='income' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-500'; ?>">
                            <i class="fas <?php echo $t['type']==='income' ? 'fa-arrow-down' : 'fa-arrow-up'; ?> text-xs"></i>
                        </div>
                        <div>
                            <p class="text-xs font-black text-slate-900 dark:text-white"><?php echo Helpers::e($t['category']); ?></p>
                            <p class="text-[9px] text-slate-400 font-bold"><?php echo date('d/m/Y', strtotime($t['created_at'])); ?></p>
                        </div>
                    </div>
                    <p class="font-black text-sm <?php echo $t['type']==='income' ? 'text-emerald-600' : 'text-red-500'; ?>">
                        <?php echo $t['type']==='income' ? '+' : '-'; ?><?php echo number_format($t['amount'],0,'.',' '); ?> <?php echo $t['symbol']; ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Payments to Execute -->
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-slate-50 dark:border-slate-800">
                <h2 class="text-xl font-black text-slate-900 dark:text-white">Décaissements à Effectuer</h2>
            </div>
            <?php if(empty($pendingPayList)): ?>
            <div class="p-16 text-center text-slate-400">
                <i class="fas fa-check-circle text-4xl mb-4 block text-emerald-300"></i>
                <p class="font-bold">Aucun paiement en attente</p>
            </div>
            <?php else: ?>
            <div class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php foreach($pendingPayList as $r): ?>
                <div class="flex items-center justify-between px-8 py-4">
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($r['title']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400">Demandé par: <?php echo Helpers::e($r['requester']); ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <p class="text-sm font-black text-amber-600"><?php echo number_format($r['estimated_cost'],0,'.',' '); ?> <?php echo $r['symbol']; ?></p>
                        <form method="POST" action="requisitions.php">
                            <input type="hidden" name="requisition_id" value="<?php echo $r['id']; ?>">
                            <input type="hidden" name="status" value="paid">
                            <button name="update_status" class="px-4 py-2 bg-teal-600 text-white text-[9px] font-black uppercase rounded-xl hover:bg-teal-700 transition-all">
                                Payer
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
