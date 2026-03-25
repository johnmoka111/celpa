<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$pageTitle = "Bienvenue";

// Fetch Latest News
$news = $db->query("SELECT * FROM posts WHERE type = 'news' AND status = 'published' ORDER BY published_at DESC LIMIT 3")->fetchAll();
// Fetch Upcoming Programs
$programs = $db->query("SELECT * FROM posts WHERE type = 'program' AND status = 'published' ORDER BY published_at DESC LIMIT 2")->fetchAll();

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<main class="space-y-32 pb-32">
    <!-- Hero Section -->
    <section class="relative min-h-[80vh] flex items-center overflow-hidden">
        <div class="absolute inset-0 bg-slate-900">
             <!-- Abstract background elements -->
            <div class="absolute top-[-10%] right-[-10%] w-[600px] h-[600px] bg-indigo-600/20 rounded-full blur-[120px] animate-pulse"></div>
            <div class="absolute bottom-[-20%] left-[-10%] w-[500px] h-[500px] bg-purple-600/20 rounded-full blur-[120px]"></div>
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-20"></div>
        </div>

        <div class="container mx-auto px-6 relative z-10">
            <div class="max-w-4xl">
                <span class="inline-block px-4 py-2 bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 text-xs font-black uppercase tracking-[0.3em] rounded-full mb-8">
                    Découvrez le Hub Digital de la CELPA-J
                </span>
                <h1 class="text-6xl md:text-8xl font-black text-white leading-[1.1] mb-10 tracking-tight">
                    La Jeunesse de demain se construit <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 via-purple-400 to-pink-400">aujourd'hui.</span>
                </h1>
                <p class="text-xl text-slate-400 font-medium max-w-2xl leading-relaxed mb-12">
                    Plateforme officielle de la 5ème CELPA Kajangu. Gérez votre identité, restez informé de nos activités et participez à la solidarité jeunesse.
                </p>
                <div class="flex flex-wrap gap-6">
                    <a href="register.php" class="px-10 py-5 bg-indigo-600 text-white font-black text-lg rounded-2xl shadow-2xl shadow-indigo-500/20 hover:bg-indigo-700 hover:-translate-y-1 transition-all">
                        Devenir Membre
                    </a>
                    <a href="actualites.php" class="px-10 py-5 bg-white/10 backdrop-blur-md border border-white/10 text-white font-black text-lg rounded-2xl hover:bg-white/20 transition-all">
                        Explorer les News
                    </a>
                </div>
            </div>
        </div>

        <!-- Scroll Indicator -->
        <div class="absolute bottom-10 left-1/2 -translate-x-1/2 animate-bounce">
            <i class="fas fa-chevron-down text-white/20 text-2xl"></i>
        </div>
    </section>

    <!-- Latest News -->
    <section class="container mx-auto px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-8 mb-16">
            <div>
                <h2 class="text-[10px] font-black text-indigo-500 uppercase tracking-[0.5em] mb-4">À la une</h2>
                <h3 class="text-4xl md:text-5xl font-black text-slate-900 dark:text-white tracking-tighter">Dernières Actualités</h3>
            </div>
            <a href="actualites.php" class="text-sm font-black text-slate-400 hover:text-indigo-600 uppercase tracking-widest transition-all">Voir tout le blog <i class="fas fa-arrow-right ml-2 text-xs"></i></a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
            <?php foreach($news as $post): ?>
            <article class="group relative bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 overflow-hidden hover:shadow-2xl hover:shadow-indigo-500/10 hover:-translate-y-2 transition-all duration-500">
                <div class="aspect-[16/10] overflow-hidden relative">
                    <img src="<?php echo $post['featured_image'] ? SITE_URL . '/' . $post['featured_image'] : 'https://images.unsplash.com/photo-1438232992991-995b7058bbb3?q=80&w=2073&auto=format&fit=crop'; ?>" 
                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700" alt="">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 to-transparent opacity-60"></div>
                    <span class="absolute top-6 left-6 px-4 py-2 bg-indigo-600 text-white text-[10px] font-black uppercase tracking-widest rounded-xl shadow-lg shadow-indigo-500/20">
                        Actualité
                    </span>
                </div>
                <div class="p-8 md:p-10">
                    <div class="flex items-center gap-4 text-[10px] font-black text-slate-400 uppercase tracking-widest mb-6">
                        <span><?php echo date('d M Y', strtotime($post['published_at'])); ?></span>
                        <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full"></span>
                        <span><?php echo $post['views']; ?> Vues</span>
                    </div>
                    <h4 class="text-2xl font-black text-slate-900 dark:text-white leading-tight mb-6 group-hover:text-indigo-600 transition-colors">
                        <?php echo Helpers::e($post['title']); ?>
                    </h4>
                    <a href="post_view.php?slug=<?php echo $post['slug']; ?>" class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-widest text-indigo-600 group/link">
                        Lire la suite 
                        <span class="w-8 h-px bg-indigo-600 group-hover/link:w-12 transition-all"></span>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="container mx-auto px-6">
        <div class="relative bg-indigo-600 rounded-[60px] p-12 md:p-24 overflow-hidden">
            <div class="absolute top-0 right-0 w-1/3 h-full bg-gradient-to-l from-white/10 to-transparent"></div>
            <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-white/10 rounded-full blur-[80px]"></div>
            
            <div class="relative z-10 flex flex-col md:flex-row items-center gap-16">
                <div class="md:w-2/3 text-center md:text-left">
                    <h3 class="text-4xl md:text-6xl font-black text-white leading-tight mb-8">Rejoignez le mouvement digital de la CELPA-J</h3>
                    <p class="text-xl text-indigo-100 font-medium mb-12 opacity-80">Recevez votre carte de membre numérique, accédez aux services financiers de solidarité et participez activement à la vie du hub.</p>
                    <div class="flex flex-wrap justify-center md:justify-start gap-6">
                        <a href="register.php" class="px-10 py-5 bg-white text-indigo-600 font-black text-lg rounded-2xl shadow-xl hover:scale-105 active:scale-95 transition-all">S'inscrire Maintenant</a>
                        <a href="verify.php" class="px-10 py-5 bg-indigo-500/30 text-white border border-white/20 font-black text-lg rounded-2xl backdrop-blur-md hover:bg-indigo-500/50 transition-all">Vérifier une Carte</a>
                    </div>
                </div>
                <div class="md:w-1/3 hidden md:block">
                     <!-- Minimal phone/card mockup -->
                     <div class="relative w-full aspect-[1.58/1] bg-slate-900 rounded-[32px] overflow-hidden shadow-2xl rotate-6 hover:rotate-0 transition-transform duration-700 p-8 border border-white/10">
                        <div class="flex items-center gap-3 mb-10">
                            <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-indigo-600">
                                <i class="fas fa-church"></i>
                            </div>
                            <div class="text-white">
                                <p class="font-black text-xs">CELPA-J</p>
                                <p class="text-[8px] opacity-60">Digital Member</p>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div class="h-2 w-2/3 bg-white/20 rounded-full"></div>
                            <div class="h-2 w-full bg-white/10 rounded-full"></div>
                            <div class="h-8 w-1/2 bg-indigo-500/30 rounded-lg mt-10"></div>
                        </div>
                        <i class="fas fa-qrcode absolute bottom-8 right-8 text-4xl text-white opacity-40"></i>
                     </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Programs & Newsletter -->
    <section class="container mx-auto px-6 grid grid-cols-1 lg:grid-cols-2 gap-16">
        <div>
            <h2 class="text-[10px] font-black text-indigo-500 uppercase tracking-[0.5em] mb-4">Agenda</h2>
            <h3 class="text-4xl font-black text-slate-900 dark:text-white mb-16 tracking-tight">Programmes à venir</h3>
            
            <div class="space-y-8">
                <?php foreach($programs as $prog): ?>
                <div class="group flex gap-8 items-start p-8 bg-slate-50 dark:bg-slate-900 rounded-[40px] border border-transparent hover:border-indigo-100 dark:hover:border-indigo-900/30 hover:bg-white dark:hover:bg-slate-800 transition-all duration-500">
                    <div class="w-24 h-24 bg-white dark:bg-slate-800 rounded-3xl flex flex-col items-center justify-center shadow-sm group-hover:shadow-xl group-hover:scale-110 transition-all">
                        <span class="text-xs font-black text-indigo-600 uppercase mb-1"><?php echo date('M', strtotime($prog['published_at'])); ?></span>
                        <span class="text-3xl font-black text-slate-900 dark:text-white"><?php echo date('d', strtotime($prog['published_at'])); ?></span>
                    </div>
                    <div class="flex-1">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Culte & Conférence</p>
                        <h4 class="text-xl font-black text-slate-900 dark:text-white mb-4"><?php echo Helpers::e($prog['title']); ?></h4>
                        <a href="post_view.php?slug=<?php echo $prog['slug']; ?>" class="text-xs font-black text-indigo-600 hover:scale-105 transition-all inline-block">Détails <i class="fas fa-arrow-right ml-1"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-slate-900 rounded-[60px] p-12 md:p-20 text-white relative overflow-hidden">
            <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/carbon-fibre.png')] opacity-10"></div>
            <div class="relative z-10">
                <div class="w-16 h-16 bg-white/10 rounded-2xl flex items-center justify-center text-3xl mb-10 border border-white/20">
                    <i class="fas fa-paper-plane text-indigo-400"></i>
                </div>
                <h3 class="text-4xl font-black mb-6 leading-tight">Restez informé de nos actualités</h3>
                <p class="text-lg text-slate-400 font-medium mb-12">Abonnez-vous à notre newsletter pour ne rien manquer du hub digital.</p>
                
                <form action="subscribe.php" method="POST" class="space-y-4">
                    <div class="relative">
                        <input type="email" name="email" required placeholder="Votre adresse email" 
                            class="w-full h-20 px-10 bg-white/5 border-2 border-white/10 rounded-3xl font-bold focus:bg-white/10 focus:border-indigo-500 transition-all outline-none">
                        <button type="submit" class="absolute top-2 right-2 bottom-2 px-8 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm uppercase tracking-widest rounded-2xl transition-all">
                            S'abonner
                        </button>
                    </div>
                    <p class="text-[10px] text-slate-500 font-black uppercase tracking-widest text-center">Engagement respecté : Zéro Spam.</p>
                </form>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/templates/footer.php'; ?>
