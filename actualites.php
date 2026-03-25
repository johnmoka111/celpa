<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$pageTitle = "Actualités";

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Fetch News with pagination
$totalPosts = $db->query("SELECT COUNT(*) FROM posts WHERE type = 'news' AND status = 'published'")->fetchColumn();
$totalPages = ceil($totalPosts / $limit);

$posts = $db->prepare("SELECT * FROM posts WHERE type = 'news' AND status = 'published' ORDER BY published_at DESC LIMIT ? OFFSET ?");
$posts->bindValue(1, $limit, PDO::PARAM_INT);
$posts->bindValue(2, $offset, PDO::PARAM_INT);
$posts->execute();
$news = $posts->fetchAll();

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="bg-slate-50 dark:bg-slate-950 pb-32">
    <!-- Header -->
    <header class="py-24 bg-white dark:bg-slate-900 border-b border-slate-100 dark:border-slate-800">
        <div class="container mx-auto px-6">
            <h1 class="text-xs font-black text-indigo-500 uppercase tracking-[0.4em] mb-4">Média & Communication</h1>
            <h2 class="text-5xl md:text-7xl font-black text-slate-900 dark:text-white tracking-tight leading-none">Journal du <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-purple-600">Digital Hub</span></h2>
            <p class="text-xl text-slate-400 font-medium mt-8 max-w-2xl">Restez connecté avec toutes les annonces, activités et témoignages de la jeunesse CELPA.</p>
        </div>
    </header>

    <main class="container mx-auto px-6 -mt-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10">
            <?php foreach($news as $post): ?>
            <article class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 overflow-hidden hover:shadow-2xl hover:shadow-indigo-500/10 hover:-translate-y-2 transition-all duration-500 group">
                <div class="aspect-[16/10] overflow-hidden relative">
                    <img src="<?php echo $post['featured_image'] ? SITE_URL . '/' . $post['featured_image'] : 'https://images.unsplash.com/photo-1438232992991-995b7058bbb3?q=80&w=2073&auto=format&fit=crop'; ?>" 
                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="">
                </div>
                <div class="p-10">
                    <div class="flex items-center gap-4 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-6">
                        <span><?php echo date('d M Y', strtotime($post['published_at'] ?? $post['created_at'])); ?></span>
                        <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span>
                        <span><?php echo $post['views']; ?> Vues</span>
                    </div>
                    <h4 class="text-2xl font-black text-slate-900 dark:text-white leading-tight mb-8 group-hover:text-indigo-600 transition-colors">
                        <?php echo Helpers::e($post['title']); ?>
                    </h4>
                    <p class="text-slate-500 dark:text-slate-400 line-clamp-3 mb-10 font-medium">
                        <?php echo strip_tags($post['content']); ?>
                    </p>
                    <a href="post_view.php?slug=<?php echo $post['slug']; ?>" class="w-full py-4 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white text-xs font-black uppercase tracking-widest rounded-2xl hover:bg-indigo-600 hover:text-white transition-all flex items-center justify-center gap-3">
                        Lire l'article <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if($totalPages > 1): ?>
        <div class="mt-24 flex justify-center items-center gap-4">
            <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>" class="w-14 h-14 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl flex items-center justify-center text-slate-400 hover:text-indigo-600 transition-all shadow-sm">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>

            <?php for($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="w-14 h-14 <?php echo $i === $page ? 'bg-indigo-600 text-white shadow-xl shadow-indigo-200' : 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 text-slate-400 hover:border-indigo-600 hover:text-indigo-600'; ?> rounded-2xl flex items-center justify-center font-black transition-all">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if($page < $totalPages): ?>
                <a href="?page=<?php echo $page+1; ?>" class="w-14 h-14 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl flex items-center justify-center text-slate-400 hover:text-indigo-600 transition-all shadow-sm">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
