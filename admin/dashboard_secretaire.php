<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['secretaire']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalMembers   = $db->query("SELECT COUNT(*) FROM members")->fetchColumn();
$activeMembers  = $db->query("SELECT COUNT(*) FROM members WHERE status='active'")->fetchColumn();
$pendingMembers = $db->query("SELECT COUNT(*) FROM members WHERE status='pending'")->fetchColumn();
$thisMonth      = $db->query("SELECT COUNT(*) FROM members WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();

$recentMembers = $db->query("SELECT * FROM members ORDER BY created_at DESC LIMIT 6")->fetchAll();

$pageTitle = "Tableau de Bord — Secrétariat";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome Banner -->
    <div class="relative overflow-hidden bg-gradient-to-r from-sky-600 to-indigo-700 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="absolute right-20 bottom-0 w-40 h-40 bg-white/10 rounded-full blur-xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-sky-200 mb-2">Bienvenue,</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-sky-200 font-medium mt-2">Secrétaire — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="member_add.php" class="px-6 py-3 bg-white text-indigo-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-user-plus mr-2"></i>Nouveau Membre
                </a>
                <a href="members.php" class="px-6 py-3 bg-white/20 backdrop-blur-sm border border-white/30 text-white font-black rounded-2xl text-sm hover:bg-white/30 transition-all">
                    <i class="fas fa-users mr-2"></i>Voir tous les membres
                </a>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <?php $stats = [
            ['label'=>'Total Membres', 'value'=>$totalMembers, 'icon'=>'fa-users', 'color'=>'sky'],
            ['label'=>'Membres Actifs', 'value'=>$activeMembers, 'icon'=>'fa-user-check', 'color'=>'emerald'],
            ['label'=>'En Attente', 'value'=>$pendingMembers, 'icon'=>'fa-user-clock', 'color'=>'amber'],
            ['label'=>'Ce Mois', 'value'=>$thisMonth, 'icon'=>'fa-user-plus', 'color'=>'indigo'],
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

    <!-- Recent Registrations -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex items-center justify-between">
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Dernières Inscriptions</h2>
            <a href="members.php?filter=pending" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest hover:underline">Voir les en attente →</a>
        </div>
        <div class="divide-y divide-slate-50 dark:divide-slate-800">
            <?php foreach($recentMembers as $m): ?>
            <div class="flex items-center justify-between px-8 py-5 hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-black text-slate-400">
                        <?php if($m['photo']): ?><img src="<?php echo SITE_URL.'/'.$m['photo']; ?>" class="w-full h-full object-cover"><?php else: echo strtoupper(substr($m['full_name'],0,1)); endif; ?>
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($m['full_name']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400"><?php echo $m['matricule']; ?> • <?php echo date('d/m/Y', strtotime($m['created_at'])); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase <?php echo $m['status']==='active' ? 'bg-emerald-100 text-emerald-600' : ($m['status']==='pending' ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-slate-500'); ?>">
                        <?php echo $m['status']; ?>
                    </span>
                    <a href="member_view.php?id=<?php echo $m['id']; ?>" class="w-8 h-8 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all text-xs">
                        <i class="fas fa-eye"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php'; ?>
