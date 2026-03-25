<?php
require_once __DIR__ . '/init.php';

use Core\Auth;
use Core\Helpers;

$pageTitle = "Accès Refusé";
include __DIR__ . '/templates/header.php';
?>

<div class="min-h-screen flex items-center justify-center p-6 bg-gradient-to-br from-slate-900 via-slate-950 to-indigo-950">
    <!-- Background Decoration -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-indigo-600/10 rounded-full blur-[120px]"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-600/10 rounded-full blur-[120px]"></div>
    </div>

    <div class="relative max-w-lg w-full text-center">
        <!-- Icon -->
        <div class="inline-flex items-center justify-center w-32 h-32 bg-red-500/10 border-2 border-red-500/20 text-red-400 rounded-[48px] mb-10 mx-auto backdrop-blur-sm">
            <i class="fas fa-shield-alt text-5xl"></i>
        </div>

        <!-- Text -->
        <h1 class="text-6xl font-black text-white tracking-tight mb-4">403</h1>
        <h2 class="text-2xl font-black text-white mb-4">Accès Refusé</h2>
        <p class="text-slate-400 font-medium leading-relaxed mb-10">
            Vous ne disposez pas des permissions nécessaires pour accéder à cette ressource.<br>
            Contactez votre administrateur système si vous pensez qu'il s'agit d'une erreur.
        </p>

        <!-- Info Box -->
        <div class="bg-white/5 border border-white/10 backdrop-blur-md rounded-[32px] p-6 mb-10 text-left space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Votre rôle</span>
                <span class="px-3 py-1 bg-indigo-500/20 text-indigo-300 text-[10px] font-black uppercase tracking-widest rounded-full">
                    <?php echo str_replace('_', ' ', $_SESSION['role_slug'] ?? 'inconnu'); ?>
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Connecté en tant que</span>
                <span class="text-sm font-black text-white"><?php echo htmlspecialchars($_SESSION['user_full_name'] ?? 'Inconnu'); ?></span>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="javascript:history.back()" class="px-8 py-4 bg-white/10 border border-white/20 backdrop-blur-sm text-white font-black rounded-2xl hover:bg-white/20 transition-all flex items-center justify-center gap-3">
                <i class="fas fa-arrow-left text-sm"></i> Retour
            </a>
            <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-2xl shadow-2xl shadow-indigo-500/30 hover:bg-indigo-700 hover:-translate-y-1 transition-all flex items-center justify-center gap-3">
                <i class="fas fa-th-large text-sm"></i> Mon Tableau de Bord
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
