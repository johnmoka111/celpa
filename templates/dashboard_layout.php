<?php
use Core\Auth;
use Core\Helpers;

Auth::requireLogin();
$user_name = $_SESSION['user_full_name'] ?? 'Utilisateur';
$role_name = $_SESSION['role_slug'] ?? 'role';
$pageTitle = $pageTitle ?? "Tableau de Bord";

include __DIR__ . '/header.php';
?>

<div class="min-h-screen flex flex-col lg:flex-row bg-slate-50 dark:bg-slate-950">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 bg-white dark:bg-slate-900 w-72 shadow-2xl z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 border-r border-slate-100 dark:border-slate-800">
        <div class="h-full flex flex-col p-8">
            <div class="flex items-center gap-4 mb-12">
                <div class="w-12 h-12 bg-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-indigo-200 dark:shadow-none">
                    <i class="fas fa-church text-xl"></i>
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 dark:text-white tracking-tight"><?php echo SITE_NAME; ?></h1>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Digital Hub</p>
                </div>
            </div>

<?php
// Determine the dashboard link per role
$dashLinks = [
    'secretaire'    => '/admin/dashboard_secretaire.php',
    'tresorier'     => '/admin/dashboard_tresorier.php',
    'caissier'      => '/admin/dashboard_caissier.php',
    'logistique'    => '/admin/dashboard_logistique.php',
    'communication' => '/admin/dashboard_communication.php',
    'protocole'     => '/admin/dashboard_protocole.php',
];
$myDash = SITE_URL . ($dashLinks[$role_name] ?? '/admin/dashboard.php');

// Helper: is current page matching?
function navActive($keyword) {
    return strpos($_SERVER['PHP_SELF'], $keyword) !== false
        ? 'bg-indigo-600 text-white shadow-xl shadow-indigo-200 dark:shadow-none'
        : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-indigo-600';
}
?>
            <nav class="flex-1 space-y-1 overflow-y-auto pr-2 custom-scrollbar">

                <!-- Dashboard (role-specific) -->
                <a href="<?php echo $myDash; ?>" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('dashboard'); ?> font-bold transition-all">
                    <i class="fas fa-th-large"></i>
                    <span>Mon Tableau de Bord</span>
                </a>

                <!-- ═══ SECRÉTARIAT ═══ -->
                <?php if (Auth::hasRole(['super_admin', 'admin', 'secretaire'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Secrétariat</div>
                <a href="<?php echo SITE_URL; ?>/admin/members.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('members'); ?> font-bold transition-all">
                    <i class="fas fa-users"></i><span>Membres</span>
                </a>
                <?php endif; ?>

                <!-- ═══ FINANCE ═══ -->
                <?php if (Auth::hasRole(['super_admin', 'admin', 'tresorier', 'caissier'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Finances</div>
                <?php if (Auth::hasRole(['super_admin', 'admin', 'caissier'])): ?>
                <a href="<?php echo SITE_URL; ?>/admin/finance.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('finance.php'); ?> font-bold transition-all group">
                    <i class="fas fa-wallet group-hover:text-emerald-400 transition-colors"></i><span>Caisse & Transactions</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::hasRole(['super_admin', 'admin', 'tresorier'])): ?>
                <a href="<?php echo SITE_URL; ?>/admin/cosej.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('cosej'); ?> font-bold transition-all group">
                    <i class="fas fa-book-open group-hover:text-amber-400 transition-colors"></i><span>COSE-J / Épargne</span>
                </a>
                <a href="<?php echo SITE_URL; ?>/admin/loan_requests.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('loan_requests'); ?> font-bold transition-all group">
                    <i class="fas fa-hand-holding-usd group-hover:text-amber-400 transition-colors"></i><span>Demandes de Prêt</span>
                </a>
                <?php endif; ?>
                <?php if (Auth::hasRole(['super_admin', 'admin'])): ?>
                <a href="<?php echo SITE_URL; ?>/admin/finance_report.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('finance_report'); ?> font-bold transition-all group">
                    <i class="fas fa-chart-bar group-hover:text-indigo-400 transition-colors"></i><span>Rapport Financier</span>
                </a>
                <?php endif; ?>
                <?php endif; ?>

                <!-- ═══ COMMUNICATION ═══ -->
                <?php if (Auth::hasRole(['super_admin', 'admin', 'communication'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Communication</div>
                <a href="<?php echo SITE_URL; ?>/admin/posts.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('posts'); ?> font-bold transition-all group">
                    <i class="fas fa-bullhorn group-hover:text-pink-400 transition-colors"></i><span>Actualités & Médias</span>
                </a>
                <?php endif; ?>

                <!-- ═══ OPÉRATIONS / LOGISTIQUE ═══ -->
                <?php if (Auth::hasRole(['super_admin', 'admin', 'logistique', 'tresorier', 'caissier'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Logistique</div>
                <?php if (Auth::hasRole(['super_admin', 'admin', 'logistique'])): ?>
                <a href="<?php echo SITE_URL; ?>/admin/inventory.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('inventory'); ?> font-bold transition-all group">
                    <i class="fas fa-boxes group-hover:text-amber-400 transition-colors"></i><span>Stock & Inventaire</span>
                </a>
                <?php if (Auth::hasRole(['super_admin', 'admin'])): ?>
                <a href="<?php echo SITE_URL; ?>/admin/inventory_report.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('inventory_report'); ?> font-bold transition-all group">
                    <i class="fas fa-clipboard-list group-hover:text-amber-400 transition-colors"></i><span>Rapport Inventaire</span>
                </a>
                <?php endif; ?>
                <?php endif; ?>
                <a href="<?php echo SITE_URL; ?>/admin/requisitions.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('requisitions'); ?> font-bold transition-all group">
                    <i class="fas fa-file-signature group-hover:text-indigo-400 transition-colors"></i><span>États de Besoin</span>
                </a>
                <?php endif; ?>

                <!-- ═══ PROTOCOLE / PRÉSENCES ═══ -->
                <?php if (Auth::hasRole(['super_admin', 'admin', 'protocole', 'secretaire'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Protocole</div>
                <a href="<?php echo SITE_URL; ?>/admin/events.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('events'); ?> font-bold transition-all group">
                    <i class="fas fa-calendar-check group-hover:text-rose-400 transition-colors"></i><span>Présences & Cultes</span>
                </a>
                <?php endif; ?>

                <!-- ═══ ADMINISTRATION ═══ -->
                <?php if (Auth::hasRole(['super_admin'])): ?>
                <div class="pt-5 pb-1 px-4 text-[9px] font-black text-slate-400 uppercase tracking-[0.25em]">Administration</div>
                <a href="<?php echo SITE_URL; ?>/admin/users.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('users'); ?> font-bold transition-all group">
                    <i class="fas fa-user-cog group-hover:text-purple-400 transition-colors"></i><span>Agents & Accès</span>
                </a>
                <a href="<?php echo SITE_URL; ?>/admin/settings.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl <?php echo navActive('settings'); ?> font-bold transition-all group">
                    <i class="fas fa-cog group-hover:text-slate-300 transition-colors"></i><span>Paramètres</span>
                </a>
                <?php endif; ?>

            </nav>

            <div class="mt-auto pt-6 border-t border-slate-100 dark:border-slate-800">
                <a href="<?php echo SITE_URL; ?>/logout.php" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 font-bold transition-all">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 lg:ml-72 min-h-screen flex flex-col">
        <!-- Topbar -->
        <header class="h-20 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800 px-8 flex items-center justify-between sticky top-0 z-40 no-print">
            <div class="flex items-center gap-4">
                <button id="toggle-sidebar" class="lg:hidden w-10 h-10 flex items-center justify-center text-slate-500 dark:text-slate-400">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 class="text-lg font-extrabold text-slate-800 dark:text-white"><?php echo $pageTitle; ?></h2>
            </div>

            <a href="<?php echo SITE_URL; ?>/admin/profile.php" class="flex items-center gap-6 group">
                <div class="hidden md:flex flex-col items-end">
                    <span class="text-sm font-black text-slate-900 dark:text-white uppercase group-hover:text-indigo-600 transition-colors"><?php echo Helpers::e($user_name); ?></span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest"><?php echo str_replace('_', ' ', $role_name); ?></span>
                </div>
                <div class="w-12 h-12 bg-indigo-50 dark:bg-slate-800 rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-black shadow-sm ring-1 ring-slate-100 dark:ring-slate-700 group-hover:ring-indigo-300 transition-all">
                    <?php if (isset($_SESSION['user_photo']) && $_SESSION['user_photo']): ?>
                        <img src="<?php echo SITE_URL . '/' . $_SESSION['user_photo']; ?>" class="w-full h-full object-cover rounded-2xl">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    <?php endif; ?>
                </div>
            </a>
        </header>

        <!-- Page Content -->
        <div class="p-4 md:p-8 lg:p-12 flex-1 relative">

<script>
    // Sidebar Toggle for Mobile
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('toggle-sidebar');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('-translate-x-full');
        });

        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                sidebar.classList.add('-translate-x-full');
            }
        });
    }
</script>
