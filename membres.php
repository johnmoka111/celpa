<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$pageTitle = "Annuaire des Membres";

$search = $_GET['q'] ?? '';
$query = "SELECT full_name, matricule, photo, post, status FROM members WHERE status = 'active'";
if ($search) {
    $query .= " AND (full_name LIKE ? OR matricule LIKE ?)";
}
$query .= " ORDER BY full_name ASC LIMIT 40";

$stmt = $db->prepare($query);
if ($search) {
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt->execute();
}
$members = $stmt->fetchAll();

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="bg-slate-50 dark:bg-slate-950 pb-32">
    <header class="py-24 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800">
        <div class="container mx-auto px-6 text-center">
            <h1 class="text-xs font-black text-indigo-500 uppercase tracking-[0.4em] mb-4">Communauté</h1>
            <h2 class="text-5xl font-black text-slate-900 dark:text-white tracking-tight leading-none">Annuaire des Membres</h2>
            
            <form action="membres.php" method="GET" class="mt-12 max-w-xl mx-auto flex gap-4">
                <input type="text" name="q" value="<?php echo Helpers::e($search); ?>" placeholder="Rechercher un membre ou un matricule..." 
                    class="flex-1 px-8 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold outline-none focus:border-indigo-600 transition-all">
                <button type="submit" class="px-8 bg-indigo-600 text-white rounded-2xl font-black hover:bg-indigo-700 transition-all">
                    <i class="fas fa-search"></i>
                </button>
            </form>
        </div>
    </header>

    <main class="container mx-auto px-6 py-20">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <?php foreach ($members as $mbr): ?>
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] border border-slate-100 dark:border-slate-800 text-center hover:shadow-2xl hover:shadow-indigo-500/5 transition-all group">
                <div class="w-24 h-24 rounded-[32px] overflow-hidden mx-auto mb-6 ring-4 ring-slate-50 dark:ring-slate-800 group-hover:ring-indigo-50 transition-all">
                    <?php if ($mbr['photo']): ?>
                        <img src="<?php echo SITE_URL . '/' . $mbr['photo']; ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-300">
                            <i class="fas fa-user text-2xl"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <h4 class="font-black text-slate-900 dark:text-white mb-2"><?php echo Helpers::e($mbr['full_name']); ?></h4>
                <p class="text-[10px] font-black text-indigo-500 uppercase tracking-widest mb-6"><?php echo Helpers::e($mbr['matricule']); ?></p>
                <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 rounded-full text-[10px] font-black uppercase">
                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                    Membre Actif
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($members)): ?>
            <div class="text-center py-20">
                <i class="fas fa-search text-4xl text-slate-200 mb-4 block"></i>
                <p class="text-slate-400 font-bold">Aucun membre ne correspond à votre recherche.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
