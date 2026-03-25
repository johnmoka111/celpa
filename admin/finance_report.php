<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'tresorier']);

$db = Database::getInstance();

// Filters
$startDate    = $_GET['start_date']    ?? date('Y-m-01');
$endDate      = $_GET['end_date']      ?? date('Y-m-d');
$filterSource = $_GET['source_module'] ?? 'all';

$sourceWhere = ($filterSource !== 'all') ? "AND t.source_module = '$filterSource'" : '';

// Fetch Totals
$stats = $db->prepare("
    SELECT 
        SUM(CASE WHEN type = 'income' AND c.code = 'CDF' THEN amount ELSE 0 END) as total_cdf_in,
        SUM(CASE WHEN type = 'expense' AND c.code = 'CDF' THEN amount ELSE 0 END) as total_cdf_out,
        SUM(CASE WHEN type = 'income' AND c.code = 'USD' THEN amount ELSE 0 END) as total_usd_in,
        SUM(CASE WHEN type = 'expense' AND c.code = 'USD' THEN amount ELSE 0 END) as total_usd_out
    FROM transactions t
    JOIN currencies c ON t.currency_id = c.id
    WHERE DATE(t.created_at) BETWEEN ? AND ? $sourceWhere
");
$stats->execute([$startDate, $endDate]);
$report = $stats->fetch();

$transactions = $db->prepare("
    SELECT t.*, c.code as currency_code, u.full_name as recorder
    FROM transactions t
    JOIN currencies c ON t.currency_id = c.id
    JOIN users u ON t.recorded_by = u.id
    WHERE DATE(t.created_at) BETWEEN ? AND ? $sourceWhere
    ORDER BY t.created_at ASC
");
$transactions->execute([$startDate, $endDate]);
$data = $transactions->fetchAll();

$pageTitle = "Rapport Financier";
include __DIR__ . '/../templates/header.php';
?>

<div class="min-h-screen bg-white py-12 px-8 max-w-5xl mx-auto shadow-xl my-10 print:m-0 print:shadow-none print:max-w-none">
    
    <!-- Filter Bar -->
    <form method="GET" class="flex flex-wrap items-end gap-4 mb-8 no-print">
        <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Date début</label>
            <input type="date" name="start_date" value="<?php echo $startDate; ?>" class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Date fin</label>
            <input type="date" name="end_date" value="<?php echo $endDate; ?>" class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none">
        </div>
        <div class="flex flex-col gap-1">
            <label class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Source</label>
            <select name="source_module" class="px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none">
                <option value="all" <?php echo $filterSource==='all'?'selected':''; ?>>Toutes sources</option>
                <option value="manual_entry"   <?php echo $filterSource==='manual_entry'?'selected':''; ?>>Saisie manuelle</option>
                <option value="cosej"          <?php echo $filterSource==='cosej'?'selected':''; ?>>COSE-J</option>
                <option value="online_payment" <?php echo $filterSource==='online_payment'?'selected':''; ?>>Mobile Money</option>
                <option value="choir"          <?php echo $filterSource==='choir'?'selected':''; ?>>Chorales</option>
            </select>
        </div>
        <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white font-black rounded-xl text-sm hover:bg-indigo-700 transition-all">
            <i class="fas fa-filter mr-1"></i> Filtrer
        </button>
        <button type="button" onclick="window.print()" class="px-6 py-2.5 bg-slate-900 text-white font-black rounded-xl text-sm hover:bg-black transition-all">
            <i class="fas fa-print mr-1"></i> Imprimer
        </button>
    </form>

    <!-- Report Header -->
    <div class="flex justify-between items-start border-b-4 border-slate-900 pb-8">
        <div class="flex items-center gap-6">
            <div class="w-20 h-20 bg-slate-900 rounded-3xl flex items-center justify-center text-white">
                <i class="fas fa-church text-4xl"></i>
            </div>
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter uppercase"><?php echo SITE_NAME; ?></h1>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.4em] mt-2">Département des Finances & Trésorerie</p>
            </div>
        </div>
        <div class="text-right">
            <h2 class="text-2xl font-black text-slate-900 uppercase">Rapport de Caisse</h2>
            <p class="text-sm font-bold text-slate-500 mt-1">Période du <?php echo date('d/m/Y', strtotime($startDate)); ?> au <?php echo date('d/m/Y', strtotime($endDate)); ?></p>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 gap-8 my-12">
        <?php 
        $cdfBalance = $report['total_cdf_in'] - $report['total_cdf_out'];
        $usdBalance = $report['total_usd_in'] - $report['total_usd_out'];
        
        $catIncomes = [];
        $totalIncomeCDF = 0;
        foreach($data as $t) {
            if($t['type'] == 'income' && $t['currency_code'] == 'CDF') {
                if(!isset($catIncomes[$t['category']])) $catIncomes[$t['category']] = 0;
                $catIncomes[$t['category']] += $t['amount'];
                $totalIncomeCDF += $t['amount'];
            }
        }
        ?>
        <div class="p-8 bg-slate-50 rounded-[32px] border border-slate-100">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Mouvement de Caisse (CDF)</p>
            <div class="flex justify-between items-end">
                <div>
                    <p class="text-xs font-bold text-emerald-600 uppercase mb-1">Total Entrées: +<?php echo number_format($report['total_cdf_in'], 0, '.', ' '); ?></p>
                    <p class="text-xs font-bold text-red-500 uppercase">Total Sorties: -<?php echo number_format($report['total_cdf_out'], 0, '.', ' '); ?></p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Solde Net</p>
                    <p class="text-4xl font-black text-slate-900"><?php echo number_format($cdfBalance, 0, '.', ' '); ?> <span class="text-sm opacity-40">FC</span></p>
                </div>
            </div>
        </div>
        <div class="p-8 bg-slate-50 rounded-[32px] border border-slate-100">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Mouvement de Caisse (USD)</p>
            <div class="flex justify-between items-end">
                <div>
                    <p class="text-xs font-bold text-emerald-600 uppercase mb-1">Total Entrées: +<?php echo number_format($report['total_usd_in'], 2); ?></p>
                    <p class="text-xs font-bold text-red-500 uppercase">Total Sorties: -<?php echo number_format($report['total_usd_out'], 2); ?></p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Solde Net</p>
                    <p class="text-4xl font-black text-slate-900"><?php echo number_format($usdBalance, 2); ?> <span class="text-sm opacity-40">$</span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Insights (Income focus) -->
    <div class="mb-16">
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-6 text-center">Répartition des Entrées (CDF)</p>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php foreach($catIncomes as $cat => $amt): 
                $perc = ($totalIncomeCDF > 0) ? round(($amt / $totalIncomeCDF)*100) : 0;
            ?>
            <div class="p-6 bg-white border border-slate-100 rounded-3xl">
                <div class="flex justify-between items-center mb-3">
                    <span class="text-[10px] font-black text-slate-900 uppercase"><?php echo Helpers::e($cat); ?></span>
                    <span class="text-xs font-black text-indigo-600"><?php echo $perc; ?>%</span>
                </div>
                <div class="w-full h-2 bg-slate-50 rounded-full overflow-hidden">
                    <div class="h-full bg-indigo-600" style="width: <?php echo $perc; ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Data Table -->
    <div class="overflow-hidden bg-white rounded-3xl border border-slate-100">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-900 text-white">
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest">Date</th>
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest">Désignation</th>
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest">Source</th>
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest">Agent</th>
                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-right">Mouvement</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                <?php foreach ($data as $t): ?>
                <tr class="hover:bg-slate-50/50 transition-colors">
                    <td class="px-8 py-5 text-sm font-bold text-slate-500"><?php echo date('d/m/Y', strtotime($t['created_at'])); ?></td>
                    <td class="px-8 py-5">
                        <p class="text-sm font-black text-slate-900"><?php echo Helpers::e($t['category']); ?></p>
                        <p class="text-[10px] text-slate-400 font-medium italic mt-1"><?php echo Helpers::e($t['description']); ?></p>
                    </td>
                    <td class="px-8 py-4">
                        <?php
                        $srcBadges = [
                            'manual_entry'   => ['#e2e8f0','#475569','Manuel'],
                            'cosej'          => ['#fef3c7','#b45309','COSE-J'],
                            'online_payment' => ['#d1fae5','#065f46','M-Money'],
                            'choir'          => ['#fce7f3','#9d174d','Chorale'],
                        ];
                        $src2 = $t['source_module'] ?? 'manual_entry';
                        [$bg,$fg,$lb] = $srcBadges[$src2] ?? $srcBadges['manual_entry'];
                        ?>
                        <span style="background:<?php echo $bg;?>;color:<?php echo $fg;?>;padding:3px 10px;border-radius:20px;font-size:9px;font-weight:900;letter-spacing:.1em;text-transform:uppercase;"><?php echo $lb;?></span>
                    </td>
                    <td class="px-8 py-5 text-xs font-bold uppercase text-slate-400"><?php echo Helpers::e($t['recorder']); ?></td>
                    <td class="px-8 py-5 text-right font-black">
                        <?php if ($t['type'] == 'expense'): ?>
                            <span class="text-red-500">- <?php echo number_format($t['amount'], $t['currency_code'] == 'USD' ? 2 : 0); ?> <span class="text-[9px]"><?php echo $t['currency_code']; ?></span></span>
                        <?php else: ?>
                            <span class="text-emerald-600">+ <?php echo number_format($t['amount'], $t['currency_code'] == 'USD' ? 2 : 0); ?> <span class="text-[9px]"><?php echo $t['currency_code']; ?></span></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="bg-indigo-600 text-white font-black">
                    <td colspan="3" class="px-8 py-6 text-right text-xs uppercase tracking-widest">Solde Global de Clôture</td>
                    <td class="px-8 py-6 text-right">
                        <div class="text-xl"><?php echo number_format($cdfBalance, 0); ?> FC</div>
                        <div class="text-sm opacity-80"><?php echo number_format($usdBalance, 2); ?> $</div>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Validation Signatures -->
    <div class="mt-20 flex justify-between gap-12">
        <div class="text-center w-64">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-12">Le Caissier</p>
            <div class="border-t border-slate-300 pt-4 text-sm font-bold text-slate-900">Sign.</div>
        </div>
        <div class="text-center w-64">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-12">Le Trésorier</p>
            <div class="border-t border-slate-300 pt-4 text-sm font-bold text-slate-900">Sign. & Cachet</div>
        </div>
        <div class="text-center w-64">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-12">Supervision (Curé/Responsable)</p>
            <div class="border-t border-slate-300 pt-4 text-sm font-bold text-slate-900">Visa</div>
        </div>
    </div>

    <!-- Footer -->
    <div class="mt-20 pt-8 border-t border-slate-100 text-center">
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic group">Généré le <?php echo date('d/m/Y H:i'); ?> par CELPA-J Digital Hub - Document de Gestion Interne</p>
    </div>

    <!-- Floating Action Button (Print) -->
    <div class="fixed bottom-10 right-10 flex gap-4 no-print">
        <button onclick="window.print()" class="w-16 h-16 bg-slate-900 text-white rounded-2xl shadow-2xl flex items-center justify-center hover:scale-110 active:scale-95 transition-all">
            <i class="fas fa-print text-xl"></i>
        </button>
        <button onclick="window.close()" class="w-16 h-16 bg-white text-slate-600 border border-slate-200 rounded-2xl shadow-xl flex items-center justify-center hover:bg-slate-50 transition-all">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<style>
@media print {
    body { background: white !important; }
    .no-print { display: none !important; }
    .shadow-xl { box-shadow: none !important; }
    .my-10 { margin: 0 !important; }
}
</style>

<?php include __DIR__ . '/../templates/footer.php'; ?>
