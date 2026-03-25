<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$pageTitle = "Nos Programmes";

$posts = $db->query("SELECT * FROM posts WHERE type = 'program' AND status = 'published' ORDER BY published_at DESC")->fetchAll();

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="bg-slate-50 dark:bg-slate-950 pb-32">
    <!-- Header -->
    <header class="py-24 bg-indigo-900 border-b border-white/10 relative overflow-hidden">
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-indigo-600/30 rounded-full blur-3xl"></div>
        
        <div class="container mx-auto px-6 relative z-10">
            <h1 class="text-xs font-black text-indigo-300 uppercase tracking-[0.4em] mb-4">Agenda & Événements</h1>
            <h2 class="text-5xl md:text-7xl font-black text-white tracking-tight leading-none">Nos <span class="text-indigo-400">Programmes</span></h2>
            <p class="text-xl text-indigo-100/60 font-medium mt-8 max-w-2xl">Découvrez les dates clés, les thématiques et les rendez-vous incontournables de la CELPA Kajangu.</p>
        </div>
    </header>

    <main class="container mx-auto px-6 -mt-16">
        <?php if(empty($posts)): ?>
            <div class="bg-white dark:bg-slate-900 rounded-[48px] p-24 text-center border border-slate-100 dark:border-slate-800">
                <i class="fas fa-calendar-alt text-6xl text-slate-200 mb-8 block"></i>
                <p class="text-xl font-black text-slate-400">Aucun programme publié pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                <?php foreach($posts as $post): ?>
                <article class="group relative flex flex-col md:flex-row bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 overflow-hidden hover:shadow-2xl hover:shadow-indigo-500/10 transition-all duration-500">
                    <div class="md:w-1/3 aspect-square overflow-hidden relative">
                        <img src="<?php echo $post['featured_image'] ? SITE_URL . '/' . $post['featured_image'] : 'https://images.unsplash.com/photo-1438232992991-995b7058bbb3?q=80&w=2073&auto=format&fit=crop'; ?>" 
                             class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="">
                        <div class="absolute top-6 left-6 w-16 h-16 bg-white dark:bg-slate-800 rounded-2xl flex flex-col items-center justify-center shadow-xl">
                            <span class="text-[10px] font-black text-indigo-600 uppercase mb-0.5"><?php echo date('M', strtotime($post['published_at'] ?? $post['created_at'])); ?></span>
                            <span class="text-xl font-black text-slate-900 dark:text-white"><?php echo date('d', strtotime($post['published_at'] ?? $post['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="md:w-2/3 p-10 flex flex-col justify-center">
                        <div class="flex items-center gap-4 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">
                            <span>Événement Spécial</span>
                            <span class="w-1 h-1 bg-indigo-500 rounded-full"></span>
                            <span>En Ligne</span>
                        </div>
                        <h4 class="text-2xl font-black text-slate-900 dark:text-white leading-tight mb-6 group-hover:text-indigo-600 transition-colors">
                            <?php echo Helpers::e($post['title']); ?>
                        </h4>
                        <a href="post_view.php?slug=<?php echo $post['slug']; ?>" class="inline-flex items-center gap-3 text-xs font-black uppercase tracking-widest text-indigo-600">
                            Voir les détails <i class="fas fa-chevron-right text-[8px]"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
