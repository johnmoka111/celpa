<?php
$db = Core\Database::getInstance();
$logo = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_logo'")->fetchColumn() ?: 'logo.png';
$siteName = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->fetchColumn() ?: 'CELPA-J Digital Hub';
?>
<nav class="sticky top-0 z-[100] bg-white/80 dark:bg-slate-950/80 backdrop-blur-xl border-b border-slate-100 dark:border-slate-800">
    <div class="container mx-auto px-6 h-20 flex items-center justify-between">
        <a href="index.php" class="flex items-center gap-3 group">
            <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center text-white shadow-lg shadow-indigo-200 group-hover:scale-110 transition-all">
                <i class="fas fa-church"></i>
            </div>
            <span class="text-xl font-black tracking-tight text-slate-900 dark:text-white"><?php echo Core\Helpers::e($siteName); ?></span>
        </a>

        <div class="hidden md:flex items-center gap-8 text-sm font-black uppercase tracking-widest text-slate-400">
            <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-indigo-600' : 'hover:text-slate-900 dark:hover:text-white'; ?> transition-colors">Accueil</a>
            <a href="actualites.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'actualites.php' ? 'text-indigo-600' : 'hover:text-slate-900 dark:hover:text-white'; ?> transition-colors">Actualités</a>
            <a href="programmes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'programmes.php' ? 'text-indigo-600' : 'hover:text-slate-900 dark:hover:text-white'; ?> transition-colors">Programmes</a>
            <a href="membres.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'membres.php' ? 'text-indigo-600' : 'hover:text-slate-900 dark:hover:text-white'; ?> transition-colors">Membres</a>
            <a href="verify.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'verify.php' ? 'text-indigo-600' : 'hover:text-slate-900 dark:hover:text-white'; ?> transition-colors">Vérification</a>
        </div>

        <div class="flex items-center gap-6">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="admin/dashboard.php" class="px-6 py-2.5 bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-black uppercase tracking-widest rounded-xl hover:scale-105 transition-all">Dashboard</a>
            <?php else: ?>
                <a href="login.php" class="text-xs font-black uppercase tracking-widest text-slate-400 hover:text-slate-900 dark:hover:text-white transition-all">Connexion</a>
                <a href="register.php" class="px-6 py-2.5 bg-indigo-600 text-white text-xs font-black uppercase tracking-widest rounded-xl shadow-lg shadow-indigo-200 hover:scale-105 active:scale-95 transition-all">Nous Rejoindre</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
