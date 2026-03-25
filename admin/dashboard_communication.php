<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['communication']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalPosts     = $db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$publishedPosts = $db->query("SELECT COUNT(*) FROM posts WHERE status='published'")->fetchColumn();
$draftPosts     = $db->query("SELECT COUNT(*) FROM posts WHERE status='draft'")->fetchColumn();
$totalViews     = $db->query("SELECT COALESCE(SUM(views),0) FROM posts")->fetchColumn();

$recentPosts = $db->query("
    SELECT p.*, u.full_name as author_name
    FROM posts p JOIN users u ON p.author_id=u.id
    ORDER BY p.created_at DESC LIMIT 6
")->fetchAll();

$pageTitle = "Tableau de Bord — Communication";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome -->
    <div class="relative overflow-hidden bg-gradient-to-r from-pink-600 to-rose-600 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-pink-200 mb-2">Espace Communication</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-pink-100 font-medium mt-2">Chargé(e) de Communication — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="post_edit.php" class="px-6 py-3 bg-white text-pink-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-pen mr-2"></i>Rédiger un article
                </a>
                <a href="posts.php" class="px-6 py-3 bg-white/20 border border-white/30 text-white font-black rounded-2xl text-sm hover:bg-white/30 transition-all">
                    <i class="fas fa-list mr-2"></i>Mes publications
                </a>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <?php $stats = [
            ['label'=>'Total Publications', 'value'=>$totalPosts, 'icon'=>'fa-newspaper', 'color'=>'pink'],
            ['label'=>'Publiés', 'value'=>$publishedPosts, 'icon'=>'fa-check-circle', 'color'=>'emerald'],
            ['label'=>'Brouillons', 'value'=>$draftPosts, 'icon'=>'fa-edit', 'color'=>'amber'],
            ['label'=>'Vues Totales', 'value'=>number_format($totalViews), 'icon'=>'fa-eye', 'color'=>'indigo'],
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

    <!-- Recent Posts -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex justify-between items-center">
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Publications Récentes</h2>
            <a href="post_edit.php" class="px-5 py-2.5 bg-pink-600 text-white text-xs font-black rounded-xl hover:bg-pink-700 transition-all">
                <i class="fas fa-plus mr-1"></i> Nouveau
            </a>
        </div>
        <div class="divide-y divide-slate-50 dark:divide-slate-800">
            <?php foreach($recentPosts as $p): 
                $sc = ['published'=>'emerald','draft'=>'amber','archived'=>'slate'];
                $sl = ['published'=>'Publié','draft'=>'Brouillon','archived'=>'Archivé'];
            ?>
            <div class="flex items-center justify-between px-8 py-5 hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all group">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-10 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-800">
                        <?php if($p['featured_image']): ?>
                            <img src="<?php echo SITE_URL.'/'.$p['featured_image']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-slate-300 text-xs"><i class="fas fa-image"></i></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($p['title']); ?></p>
                        <p class="text-[10px] font-bold text-slate-400"><?php echo $p['type']==='news'?'Actualité':'Programme'; ?> • <?php echo $p['views']; ?> vues • <?php echo date('d/m/Y', strtotime($p['created_at'])); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-[9px] font-black uppercase bg-<?php echo $sc[$p['status']]; ?>-100 text-<?php echo $sc[$p['status']]; ?>-600">
                        <?php echo $sl[$p['status']]; ?>
                    </span>
                    <a href="post_edit.php?id=<?php echo $p['id']; ?>" class="w-8 h-8 bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center text-slate-400 hover:bg-pink-600 hover:text-white transition-all text-xs opacity-0 group-hover:opacity-100">
                        <i class="fas fa-edit"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php'; ?>
