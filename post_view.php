<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$slug = $_GET['slug'] ?? null;

if (!$slug) { header("Location: actualites.php"); exit; }

// Fetch Post
$stmt = $db->prepare("
    SELECT p.*, u.full_name as author_name, u.photo as author_photo 
    FROM posts p JOIN users u ON p.author_id = u.id 
    WHERE p.slug = ? AND p.status = 'published'
");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) { header("Location: actualites.php"); exit; }

// Update views
$db->prepare("UPDATE posts SET views = views + 1 WHERE id = ?")->execute([$post['id']]);

// Related posts
$related = $db->prepare("
    SELECT id, title, slug, type, featured_image, views, published_at
    FROM posts WHERE status = 'published' AND id != ? AND type = ? ORDER BY views DESC LIMIT 3
");
$related->execute([$post['id'], $post['type']]);
$relatedPosts = $related->fetchAll();

$shareUrl   = urlencode(SITE_URL . '/post_view.php?slug=' . $post['slug']);
$shareTitle = urlencode($post['title']);
$pageTitle  = $post['title'] . ' — ' . SITE_NAME;
$pubDate    = date('d F Y', strtotime($post['published_at'] ?? $post['created_at']));

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<style>
/*═══════════════════════════════════════════
  ARTICLE CONTENT TYPOGRAPHY
  Styles for TinyMCE-generated HTML content
═══════════════════════════════════════════*/
.article-body {
    font-family: 'Georgia', 'Times New Roman', serif;
    font-size: 1.125rem;
    line-height: 1.85;
    color: #1e293b;
}
.dark .article-body { color: #cbd5e1; }

.article-body h1,
.article-body h2,
.article-body h3,
.article-body h4,
.article-body h5,
.article-body h6 {
    font-family: 'Inter', 'Helvetica Neue', sans-serif;
    font-weight: 900;
    color: #0f172a;
    margin-top: 2.5rem;
    margin-bottom: 1rem;
    line-height: 1.25;
    letter-spacing: -0.02em;
}
.dark .article-body h1, .dark .article-body h2,
.dark .article-body h3, .dark .article-body h4 { color: #f1f5f9; }

.article-body h1 { font-size: 2.25rem; }
.article-body h2 { font-size: 1.8rem; border-bottom: 3px solid #e2e8f0; padding-bottom: 0.5rem; }
.article-body h3 { font-size: 1.4rem; }
.article-body h4 { font-size: 1.15rem; }

.dark .article-body h2 { border-color: #334155; }

.article-body p {
    margin-bottom: 1.6rem;
    color: #334155;
}
.dark .article-body p { color: #94a3b8; }

.article-body a {
    color: #4f46e5;
    text-decoration: underline;
    font-weight: 600;
    transition: color .15s;
}
.article-body a:hover { color: #4338ca; }

.article-body strong, .article-body b {
    font-weight: 800;
    color: #0f172a;
}
.dark .article-body strong, .dark .article-body b { color: #f1f5f9; }

.article-body em, .article-body i { font-style: italic; }

.article-body ul, .article-body ol {
    margin: 1.5rem 0 1.5rem 1.75rem;
    space-y: 0.5rem;
}
.article-body ul { list-style-type: disc; }
.article-body ol { list-style-type: decimal; }
.article-body li {
    margin-bottom: 0.5rem;
    color: #475569;
    padding-left: 0.375rem;
}
.dark .article-body li { color: #94a3b8; }

.article-body blockquote {
    margin: 2.5rem 0;
    padding: 1.5rem 2rem;
    border-left: 5px solid #4f46e5;
    background: #eef2ff;
    border-radius: 0 1rem 1rem 0;
    font-style: italic;
    color: #4338ca;
    font-size: 1.05rem;
    font-weight: 600;
}
.dark .article-body blockquote { background: #1e1b4b; color: #a5b4fc; border-color: #6366f1; }

.article-body img {
    max-width: 100%;
    height: auto;
    border-radius: 1.25rem;
    margin: 2rem auto;
    display: block;
    box-shadow: 0 20px 60px rgba(0,0,0,0.12);
}

.article-body table {
    width: 100%;
    border-collapse: collapse;
    margin: 2rem 0;
    border-radius: 1rem;
    overflow: hidden;
    font-size: 0.9rem;
    font-family: 'Inter', sans-serif;
}
.article-body table th {
    background: #0f172a;
    color: white;
    padding: 1rem 1.25rem;
    text-align: left;
    font-weight: 800;
    letter-spacing: 0.05em;
    font-size: 0.75rem;
    text-transform: uppercase;
}
.article-body table td {
    padding: 0.875rem 1.25rem;
    border-bottom: 1px solid #e2e8f0;
    color: #475569;
}
.dark .article-body table td { border-color: #334155; color: #94a3b8; }
.article-body table tr:hover td { background: #f8fafc; }
.dark .article-body table tr:hover td { background: #1e293b; }
.article-body table tr:last-child td { border-bottom: none; }

.article-body pre {
    background: #0f172a;
    color: #94a3b8;
    padding: 1.5rem 2rem;
    border-radius: 1rem;
    overflow-x: auto;
    font-size: 0.875rem;
    line-height: 1.7;
    margin: 2rem 0;
}
.article-body code:not(pre code) {
    background: #f1f5f9;
    color: #4f46e5;
    padding: 0.2rem 0.5rem;
    border-radius: 0.375rem;
    font-size: 0.875rem;
    font-family: 'Fira Code', monospace;
}
.dark .article-body code:not(pre code) { background: #1e293b; color: #a5b4fc; }

.article-body hr {
    border: none;
    border-top: 2px solid #e2e8f0;
    margin: 3rem 0;
}
.dark .article-body hr { border-color: #334155; }

/* First paragraph lead style */
.article-body > p:first-of-type {
    font-size: 1.25rem;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.75;
}
.dark .article-body > p:first-of-type { color: #e2e8f0; }

/* Reading progress bar */
#reading-progress {
    position: fixed;
    top: 0;
    left: 0;
    width: 0%;
    height: 3px;
    background: linear-gradient(90deg, #4f46e5, #818cf8);
    z-index: 9999;
    transition: width 0.1s linear;
}
</style>

<!-- Reading Progress Bar -->
<div id="reading-progress"></div>

<div class="min-h-screen bg-slate-50 dark:bg-slate-950">

    <!-- ═══ HERO ═══ -->
    <header class="relative h-[65vh] min-h-[480px] flex items-end overflow-hidden">
        <!-- Background Image -->
        <img src="<?php echo $post['featured_image'] ? SITE_URL.'/'.$post['featured_image'] : 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?q=80&w=2070&auto=format&fit=crop'; ?>"
             class="absolute inset-0 w-full h-full object-cover" alt="">
        <!-- Dark gradient overlay -->
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/60 to-slate-900/20"></div>

        <div class="relative z-10 w-full container mx-auto px-6 pb-14">
            <!-- Badge -->
            <div class="flex items-center gap-3 mb-6">
                <span class="px-4 py-2 bg-indigo-600 text-white text-[10px] font-black uppercase tracking-widest rounded-xl">
                    <?php echo $post['type'] === 'news' ? '📰 Actualité' : '📋 Programme'; ?>
                </span>
                <span class="text-white/50 text-xs font-bold"><?php echo $pubDate; ?></span>
            </div>

            <!-- Title -->
            <h1 class="text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-black text-white max-w-4xl leading-tight tracking-tight mb-6">
                <?php echo Helpers::e($post['title']); ?>
            </h1>

            <!-- Author & Meta -->
            <div class="flex flex-wrap items-center gap-5">
                <div class="flex items-center gap-3">
                    <img src="<?php echo $post['author_photo'] ? SITE_URL.'/'.$post['author_photo'] : 'https://ui-avatars.com/api/?name='.urlencode($post['author_name']).'&background=4f46e5&color=fff&bold=true'; ?>"
                         class="w-10 h-10 rounded-xl object-cover border-2 border-white/20" alt="">
                    <div>
                        <p class="text-white font-black text-sm leading-none"><?php echo Helpers::e($post['author_name']); ?></p>
                        <p class="text-white/50 text-[10px] font-bold uppercase tracking-widest mt-0.5">Rédacteur</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 text-white/50">
                    <span class="flex items-center gap-1.5 text-xs font-bold">
                        <i class="fas fa-eye"></i> <?php echo number_format($post['views']); ?> vues
                    </span>
                </div>
            </div>
        </div>
    </header>

    <!-- ═══ MAIN CONTENT ═══ -->
    <main class="container mx-auto px-4 sm:px-6 py-12 md:py-16">
        <div class="max-w-3xl mx-auto">

            <!-- Article Card -->
            <article class="bg-white dark:bg-slate-900 rounded-[40px] sm:rounded-[48px] shadow-2xl shadow-slate-200/80 dark:shadow-none border border-slate-100 dark:border-slate-800 overflow-hidden -mt-20 relative z-10 mb-12">

                <!-- Inline Reading Info Bar -->
                <div class="px-8 sm:px-14 py-5 border-b border-slate-50 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4 bg-slate-50/50 dark:bg-slate-800/30">
                    <div class="flex items-center gap-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">
                        <span><i class="fas fa-calendar-alt mr-1.5"></i><?php echo $pubDate; ?></span>
                        <span><i class="fas fa-clock mr-1.5"></i><?php
                            $words = str_word_count(strip_tags($post['content']));
                            echo ceil($words / 200) . ' min de lecture';
                        ?></span>
                    </div>
                    <!-- Share Buttons (top) -->
                    <div class="flex items-center gap-3">
                        <span class="text-[9px] font-black text-slate-300 uppercase tracking-widest hidden sm:block">Partager</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank"
                            class="w-8 h-8 bg-blue-50 dark:bg-blue-900/20 text-blue-600 rounded-xl flex items-center justify-center hover:bg-blue-600 hover:text-white transition-all text-xs">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://api.whatsapp.com/send?text=<?php echo $shareTitle; ?>%20<?php echo $shareUrl; ?>" target="_blank"
                            class="w-8 h-8 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 rounded-xl flex items-center justify-center hover:bg-emerald-600 hover:text-white transition-all text-xs">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?php echo $shareTitle; ?>&url=<?php echo $shareUrl; ?>" target="_blank"
                            class="w-8 h-8 bg-sky-50 dark:bg-sky-900/20 text-sky-500 rounded-xl flex items-center justify-center hover:bg-sky-500 hover:text-white transition-all text-xs">
                            <i class="fab fa-twitter"></i>
                        </a>
                    </div>
                </div>

                <!-- ═══ ARTICLE BODY ═══ -->
                <div class="px-6 sm:px-10 md:px-14 py-12 md:py-16">
                    <div class="article-body">
                        <?php echo $post['content']; ?>
                    </div>
                </div>

                <!-- Article Footer -->
                <div class="px-8 sm:px-14 py-8 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-6">
                        <!-- Stats -->
                        <div class="flex items-center gap-4">
                            <div class="flex items-center gap-2 px-5 py-3 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-500 rounded-2xl text-sm font-black shadow-sm">
                                <i class="fas fa-eye text-indigo-400"></i>
                                <span><?php echo number_format($post['views']); ?> vues</span>
                            </div>
                        </div>
                        <!-- Social Sharing (bottom) -->
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Partager l'article</span>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $shareUrl; ?>" target="_blank"
                                class="w-10 h-10 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-500 rounded-xl flex items-center justify-center hover:bg-blue-600 hover:text-white hover:border-blue-600 transition-all shadow-sm">
                                <i class="fab fa-facebook-f text-xs"></i>
                            </a>
                            <a href="https://api.whatsapp.com/send?text=<?php echo $shareTitle; ?>%20<?php echo $shareUrl; ?>" target="_blank"
                                class="w-10 h-10 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-500 rounded-xl flex items-center justify-center hover:bg-emerald-500 hover:text-white hover:border-emerald-500 transition-all shadow-sm">
                                <i class="fab fa-whatsapp text-xs"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?text=<?php echo $shareTitle; ?>&url=<?php echo $shareUrl; ?>" target="_blank"
                                class="w-10 h-10 bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-500 rounded-xl flex items-center justify-center hover:bg-sky-500 hover:text-white hover:border-sky-500 transition-all shadow-sm">
                                <i class="fab fa-twitter text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Back Button -->
            <div class="text-center mb-16">
                <a href="actualites.php" class="inline-flex items-center gap-3 px-8 py-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 font-black rounded-2xl hover:bg-indigo-600 hover:text-white hover:border-indigo-600 transition-all shadow-sm">
                    <i class="fas fa-arrow-left text-sm"></i> Retour aux actualités
                </a>
            </div>
        </div>

        <!-- ═══ RELATED POSTS ═══ -->
        <?php if (!empty($relatedPosts)): ?>
        <div class="max-w-5xl mx-auto">
            <div class="flex items-center gap-4 mb-10">
                <div class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></div>
                <h2 class="text-sm font-black text-slate-400 uppercase tracking-[0.3em] whitespace-nowrap">Articles similaires</h2>
                <div class="flex-1 h-px bg-slate-200 dark:bg-slate-800"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
                <?php foreach($relatedPosts as $rp): ?>
                <a href="post_view.php?slug=<?php echo Helpers::e($rp['slug']); ?>"
                    class="group bg-white dark:bg-slate-900 rounded-[32px] overflow-hidden border border-slate-100 dark:border-slate-800 shadow-sm hover:shadow-2xl hover:shadow-indigo-500/10 hover:-translate-y-2 transition-all duration-300">
                    <div class="h-48 overflow-hidden bg-slate-100 dark:bg-slate-800">
                        <?php if ($rp['featured_image']): ?>
                            <img src="<?php echo SITE_URL.'/'.$rp['featured_image']; ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-slate-200 dark:text-slate-700 text-5xl">
                                <i class="fas fa-newspaper"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-6">
                        <span class="text-[9px] font-black text-indigo-500 uppercase tracking-widest">
                            <?php echo $rp['type'] === 'news' ? 'Actualité' : 'Programme'; ?>
                        </span>
                        <h3 class="text-sm font-black text-slate-900 dark:text-white mt-2 mb-3 leading-snug line-clamp-2 group-hover:text-indigo-600 transition-colors">
                            <?php echo Helpers::e($rp['title']); ?>
                        </h3>
                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-400">
                            <span><?php echo date('d M Y', strtotime($rp['published_at'] ?? $rp['created_at'])); ?></span>
                            <span><i class="fas fa-eye mr-1"></i><?php echo $rp['views']; ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
// Reading Progress Bar
const progress = document.getElementById('reading-progress');
window.addEventListener('scroll', () => {
    const docH = document.documentElement.scrollHeight - window.innerHeight;
    const pct  = docH > 0 ? (window.scrollY / docH) * 100 : 0;
    progress.style.width = Math.min(pct, 100) + '%';
});
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
