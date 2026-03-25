<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'communication']);

$db = Database::getInstance();
$pageTitle = "Gestion des Contenus (News & Programmes)";

// Handle Deletion
if (isset($_GET['delete'])) {
    $stmt = $db->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    Auth::logActivity($_SESSION['user_id'], "Suppression du post ID: " . $_GET['delete'], 'comms');
    header("Location: posts.php?msg=deleted");
    exit;
}

// Fetch Posts
$posts = $db->query("
    SELECT p.*, u.full_name as author_name 
    FROM posts p 
    JOIN users u ON p.author_id = u.id 
    ORDER BY p.created_at DESC
")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">Actualités & Programmes</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium mt-1">Gérez les publications du portail public.</p>
        </div>
        
        <a href="post_edit.php" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-[24px] shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center gap-3">
            <i class="fas fa-plus-circle"></i> Nouveau Post
        </a>
    </div>

    <!-- Posts Table -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Aperçu</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Titre / Catégorie</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">Stats</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Statut</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php if (empty($posts)): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-20 text-center">
                                <div class="flex flex-col items-center opacity-30">
                                    <i class="fas fa-newspaper text-6xl mb-4"></i>
                                    <p class="font-bold text-xl uppercase tracking-widest text-slate-500">Aucune publication pour le moment</p>
                                    <a href="post_edit.php" class="mt-4 text-indigo-600 font-black uppercase text-sm underline">Créer la première</a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($posts as $p): ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all group">
                        <td class="px-8 py-6">
                            <div class="w-24 h-16 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                                <?php if ($p['featured_image']): ?>
                                    <img src="<?php echo SITE_URL; ?>/<?php echo $p['featured_image']; ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-slate-300">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <p class="text-sm font-black text-slate-900 dark:text-white line-clamp-1"><?php echo Helpers::e($p['title']); ?></p>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-[9px] font-black uppercase tracking-widest text-slate-500 rounded">
                                    <?php echo $p['type'] === 'news' ? 'Actualité' : 'Programme'; ?>
                                </span>
                                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-tighter">Par : <?php echo Helpers::e($p['author_name']); ?></span>
                            </div>
                        </td>
                        <td class="px-8 py-6 text-center">
                            <div class="flex flex-col items-center">
                                <span class="text-sm font-black text-slate-900 dark:text-white"><?php echo $p['views']; ?></span>
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Vues</span>
                            </div>
                        </td>
                        <td class="px-8 py-6">
                            <?php 
                                $statusClass = [
                                    'published' => 'bg-emerald-100 dark:bg-emerald-900/20 text-emerald-600',
                                    'draft' => 'bg-amber-100 dark:bg-amber-900/20 text-amber-600',
                                    'archived' => 'bg-slate-100 dark:bg-slate-800 text-slate-400'
                                ];
                                $statusText = [
                                    'published' => 'Publié',
                                    'draft' => 'Brouillon',
                                    'archived' => 'Archivé'
                                ];
                                $st = $p['status'];
                            ?>
                            <span class="px-4 py-1.5 <?php echo $statusClass[$st] ?? 'bg-slate-100 text-slate-400'; ?> text-[9px] font-black uppercase tracking-widest rounded-full">
                                <?php echo $statusText[$st] ?? $st; ?>
                            </span>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="<?php echo SITE_URL; ?>/post_view.php?slug=<?php echo $p['slug']; ?>" target="_blank" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-xl flex items-center justify-center hover:bg-slate-900 hover:text-white transition-all">
                                    <i class="fas fa-external-link-alt text-xs"></i>
                                </a>
                                <a href="post_edit.php?id=<?php echo $p['id']; ?>" class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all">
                                    <i class="fas fa-edit text-xs"></i>
                                </a>
                                <button onclick="confirmDelete(<?php echo $p['id']; ?>)" class="w-10 h-10 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl flex items-center justify-center hover:bg-red-500 hover:text-white transition-all">
                                    <i class="fas fa-trash-alt text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Supprimer ce post ?',
        text: "Cette action est irréversible !",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler',
        background: document.documentElement.classList.contains('dark') ? '#0f172a' : '#ffffff',
        color: document.documentElement.classList.contains('dark') ? '#ffffff' : '#000000'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'posts.php?delete=' + id;
        }
    })
}
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
