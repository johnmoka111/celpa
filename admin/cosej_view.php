<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$db = Database::getInstance();
$memberId = $_GET['id'] ?? null;

if (!$memberId) {
    header("Location: cosej.php");
    exit;
}

// Fetch Member
$member = $db->prepare("SELECT * FROM members WHERE id = ?");
$member->execute([$memberId]);
$member = $member->fetch();

if (!$member) {
    header("Location: cosej.php");
    exit;
}

// Fetch Contributions History
$contributions = $db->prepare("
    SELECT c.*, curr.symbol, curr.code as currency_code, u.full_name as recorder
    FROM cosej_contributions c
    JOIN currencies curr ON c.currency_id = curr.id
    LEFT JOIN users u ON c.recorded_by = u.id
    WHERE c.member_id = ? AND c.status = 'validated'
    ORDER BY c.contribution_date DESC
");
$contributions->execute([$memberId]);
$history = $contributions->fetchAll();

$totalUnits = array_sum(array_column($history, 'units'));

$pageTitle = "Carnet COSE-J - " . $member['full_name'];
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Member Header -->
    <div class="relative overflow-hidden bg-slate-900 rounded-[48px] p-10 md:p-16 text-white">
        <div class="absolute top-0 right-0 w-1/3 h-full bg-gradient-to-l from-amber-500/20 to-transparent"></div>
        <div class="absolute -bottom-20 -right-20 w-80 h-80 bg-amber-600/30 rounded-full blur-[100px]"></div>
        
        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-center gap-10 text-center lg:text-left">
            <div class="flex flex-col lg:flex-row items-center gap-8">
                <div class="w-32 h-32 rounded-[40px] overflow-hidden border-4 border-white/10 shadow-2xl">
                    <?php if ($member['photo']): ?>
                        <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full bg-slate-800 flex items-center justify-center text-4xl font-black text-slate-600">
                            <?php echo substr($member['full_name'], 0, 1); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <h1 class="text-4xl md:text-5xl font-black tracking-tight"><?php echo Helpers::e($member['full_name']); ?></h1>
                    <p class="text-amber-400 font-black uppercase tracking-widest text-sm mt-2"><?php echo $member['matricule']; ?></p>
                    <div class="mt-6 flex flex-wrap justify-center lg:justify-start gap-4">
                        <span class="px-6 py-3 bg-white/10 backdrop-blur-md rounded-2xl text-xs font-black uppercase tracking-widest border border-white/10 ring-1 ring-white/10">
                            Membre Officiel Hub
                        </span>
                    </div>
                </div>
            </div>

            <div class="bg-white/5 backdrop-blur-xl border border-white/10 p-10 rounded-[48px] min-w-[280px] shadow-2xl">
                <p class="text-[10px] font-black text-amber-400 uppercase tracking-[0.3em] mb-4">Total Épargne Solidarité</p>
                <div class="flex items-baseline gap-2">
                    <p class="text-6xl font-black"><?php echo $totalUnits; ?></p>
                    <p class="text-xl font-black text-white/40 uppercase">Unités</p>
                </div>
                <p class="text-xs font-bold text-slate-400 mt-4 italic">Soit environ <?php echo number_format($totalUnits * 1000, 0, '.', ' '); ?> FC</p>
            </div>
        </div>
    </div>

    <!-- Timeline of contributions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
        <div class="lg:col-span-2 space-y-6">
            <h2 class="text-2xl font-black text-slate-900 dark:text-white px-4">Historique des Versements</h2>
            
            <?php if (empty($history)): ?>
                <div class="bg-white dark:bg-slate-900 p-20 rounded-[48px] border border-slate-100 dark:border-slate-800 text-center text-slate-400 font-bold">
                    <i class="fas fa-ghost text-4xl mb-4 block"></i>
                    Aucune contribution enregistrée pour le moment.
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($history as $c): ?>
                    <div class="group relative flex items-center justify-between p-8 bg-white dark:bg-slate-900 rounded-[32px] border border-slate-100 dark:border-slate-800 hover:shadow-2xl hover:shadow-amber-500/5 transition-all">
                        <div class="flex items-center gap-6">
                            <div class="w-14 h-14 bg-amber-50 dark:bg-amber-900/20 text-amber-600 rounded-2xl flex items-center justify-center text-xl font-black">
                                <i class="fas fa-piggy-bank"></i>
                            </div>
                            <div>
                                <p class="text-sm font-black text-slate-900 dark:text-white">Versement Hebdomadaire</p>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1">
                                    <?php echo date('d F Y', strtotime($c['contribution_date'])); ?> • Par <?php echo Helpers::e($c['recorder']); ?>
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-black text-slate-900 dark:text-white"><?php echo $c['units']; ?> <span class="text-xs text-amber-500">U</span></p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase mt-1">
                                <?php echo number_format($c['amount'], $c['currency_code'] === 'USD' ? 2 : 0, '.', ' '); ?> <?php echo $c['currency_code']; ?>
                            </p>
                        </div>
                        
                        <!-- Print single receipt -->
                        <div class="absolute inset-y-0 right-[-60px] flex items-center opacity-0 group-hover:right-[-80px] group-hover:opacity-100 transition-all no-print">
                             <a href="generate_receipt.php?id=<?php echo $c['id']; ?>" class="w-12 h-12 bg-slate-900 text-white rounded-2xl flex items-center justify-center shadow-xl"><i class="fas fa-print"></i></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar Summary -->
        <div class="space-y-8 no-print">
            <div class="bg-white dark:bg-slate-900 p-10 rounded-[48px] border border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.3em] mb-8">Informations Livret</h3>
                <div class="space-y-6">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-slate-500">Ouverture du livret</p>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo date('d/m/Y', strtotime($member['created_at'])); ?></p>
                    </div>
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-slate-500">Dernier versement</p>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo !empty($history) ? date('d/m/Y', strtotime($history[0]['contribution_date'])) : '-'; ?></p>
                    </div>
                    <div class="flex items-center justify-between p-4 bg-emerald-50 dark:bg-emerald-900/10 rounded-2xl border border-emerald-100 dark:border-emerald-900/30">
                        <p class="text-xs font-black text-emerald-600 uppercase">Statut Livret</p>
                        <span class="text-[10px] font-black uppercase text-emerald-700 bg-white px-3 py-1 rounded-full shadow-sm">Actif</span>
                    </div>
                </div>
                
                <button onclick="window.print()" class="w-full mt-10 py-5 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-white font-black text-xs uppercase tracking-widest rounded-3xl hover:bg-slate-900 hover:text-white transition-all flex items-center justify-center gap-3">
                    <i class="fas fa-print"></i> Imprimer le Carnet
                </button>
            </div>
            
            <div class="p-8 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-[40px] text-white shadow-2xl relative overflow-hidden">
                <i class="fas fa-shield-alt absolute -bottom-4 -right-4 text-7xl opacity-20"></i>
                <h4 class="text-lg font-black mb-2">Garantie Solidarité</h4>
                <p class="text-xs text-indigo-100 leading-relaxed font-bold opacity-80">Ce carnet numérique est protégé et audité. Les unités cumulées servent de garantie pour les événements majeurs de la vie du membre.</p>
            </div>
        </div>
    </div>
</div>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
