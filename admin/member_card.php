<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$db = Database::getInstance();
$id = $_GET['id'] ?? null;

if (!$id) {
    Helpers::redirect('/admin/members.php');
}

$stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    Helpers::redirect('/admin/members.php');
}

// Generate QR Code Data (Full identity verification URL)
$verificationUrl = SITE_URL . "/verify.php?matricule=" . $member['matricule'];
$qrCodeUrl = Helpers::qrCode($verificationUrl, '200x200');

// Fetch Dynamic Settings for Card
$settingsData = $db->query("SELECT * FROM settings WHERE setting_key IN ('card_theme_color', 'card_bg_image', 'card_style', 'site_name')")->fetchAll(PDO::FETCH_KEY_PAIR);
$themeColor = $settingsData['card_theme_color'] ?? 'indigo';
$cardBgImage = $settingsData['card_bg_image'] ?? '';
$cardStyle = $settingsData['card_style'] ?? 'luxury';
$siteName = $settingsData['site_name'] ?? 'CELPA-J';

// Theme Color Mapping
$colorMap = [
    'indigo'  => ['primary' => '#4f46e5', 'accent' => '#9333ea'],
    'emerald' => ['primary' => '#10b981', 'accent' => '#059669'],
    'rose'    => ['primary' => '#f43f5e', 'accent' => '#e11d48'],
    'amber'   => ['primary' => '#f59e0b', 'accent' => '#d97706'],
    'slate'   => ['primary' => '#475569', 'accent' => '#334155']
];
$colors = $colorMap[$themeColor] ?? $colorMap['indigo'];
$primaryColor = $colors['primary'];
$accentColor = $colors['accent'];

$pageTitle = "Carte de Membre - " . $member['full_name'];
include __DIR__ . '/../templates/header.php';
?>

<div class="min-h-screen bg-slate-100 dark:bg-slate-900 flex flex-col items-center justify-center p-4 md:p-8">
    
    <!-- Action Bar for Printing -->
    <div class="mb-10 flex flex-wrap justify-center gap-4 no-print">
        <a href="members.php" class="px-6 py-3 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-2xl shadow-sm hover:bg-slate-50 transition-all flex items-center gap-2">
            <i class="fas fa-arrow-left"></i> Retour
        </a>
        <button onclick="window.print()" class="px-8 py-3 bg-indigo-600 text-white font-black rounded-2xl shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center gap-2">
            <i class="fas fa-print"></i> Imprimer la Carte
        </button>
    </div>

    <!-- The Professional Card -->
    <?php if ($cardStyle === 'luxury'): ?>
    <div id="member-card" class="relative w-full max-w-[500px] aspect-[1.58/1] bg-slate-950 rounded-[30px] md:rounded-[40px] shadow-2xl overflow-hidden print:shadow-none print:m-0">
        
        <!-- Decorative Background Elements -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <?php if ($cardBgImage): ?>
                <img src="<?php echo SITE_URL.'/'.$cardBgImage; ?>" class="absolute inset-0 w-full h-full object-cover opacity-20">
            <?php endif; ?>
            <div class="absolute -top-20 -right-20 w-80 h-80 rounded-full blur-[100px]" style="background-color: <?php echo $primaryColor; ?>33;"></div>
            <div class="absolute -bottom-20 -left-20 w-80 h-80 rounded-full blur-[100px]" style="background-color: <?php echo $accentColor; ?>33;"></div>
            
            <!-- Pattern Overlay -->
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: url('https://www.transparenttextures.com/patterns/carbon-fibre.png');"></div>
            
            <!-- Border Glow -->
            <div class="absolute inset-0 border-[1.5px] border-white/10 rounded-[30px] md:rounded-[40px]"></div>
        </div>

        <div class="relative h-full flex flex-col">
            <!-- Card Header -->
            <div class="p-6 md:p-8 pb-4 flex items-start justify-between">
                <div class="flex items-center gap-3 md:gap-4">
                    <div class="w-10 h-10 md:w-12 md:h-12 bg-white rounded-xl md:rounded-2xl flex items-center justify-center shadow-xl" style="color: <?php echo $primaryColor; ?>;">
                        <i class="fas fa-church text-lg md:text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-white font-black text-sm md:text-lg leading-tight tracking-tight"><?php echo Helpers::e($siteName); ?></h2>
                        <p class="font-bold text-[7px] md:text-[8px] uppercase tracking-[0.3em]" style="color: <?php echo $accentColor; ?>;">Digital Hub Certificate</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="px-3 md:px-4 py-1.5 rounded-full" style="background-color: <?php echo $primaryColor; ?>1a; border: 1px solid <?php echo $primaryColor; ?>33;">
                        <span class="text-[8px] md:text-[9px] font-black uppercase tracking-widest" style="color: <?php echo $primaryColor; ?>;">Membre</span>
                    </div>
                </div>
            </div>

            <!-- Card Body -->
            <div class="flex-1 px-6 md:px-8 flex items-center gap-6 md:gap-8">
                <!-- Avatar -->
                <div class="relative">
                    <div class="w-24 h-24 md:w-32 md:h-32 rounded-[24px] md:rounded-[32px] overflow-hidden bg-slate-900 border-4 border-slate-800 shadow-2xl ring-1 ring-white/10">
                        <?php if ($member['photo']): ?>
                            <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-slate-700 bg-slate-900">
                                <i class="fas fa-user text-3xl md:text-4xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <!-- Status Badge on Photo -->
                    <div class="absolute -bottom-2 -right-2 w-6 h-6 md:w-8 md:h-8 text-white rounded-lg md:rounded-xl flex items-center justify-center border-4 border-slate-950 shadow-lg" style="background-color: <?php echo $accentColor; ?>;">
                        <i class="fas fa-check text-[8px] md:text-[10px]"></i>
                    </div>
                </div>

                <!-- Info -->
                <div class="flex-1 space-y-2 md:space-y-4">
                    <div>
                        <p class="text-[8px] md:text-[10px] font-black text-slate-500 uppercase tracking-widest leading-none mb-1">Nom complet</p>
                        <h3 class="text-lg md:text-2xl font-black text-white leading-tight tracking-tight uppercase"><?php echo Helpers::e($member['full_name']); ?></h3>
                    </div>
                    <div class="flex gap-4 md:gap-8">
                        <div>
                            <p class="text-[7px] md:text-[9px] font-black text-slate-500 uppercase tracking-widest leading-none mb-1">Fonction</p>
                            <p class="text-[10px] md:text-sm font-bold" style="color: <?php echo $accentColor; ?>;"><?php echo Helpers::e($member['post'] ?? 'Membre'); ?></p>
                        </div>
                        <div>
                            <p class="text-[7px] md:text-[9px] font-black text-slate-500 uppercase tracking-widest leading-none mb-1">Matricule</p>
                            <p class="text-[10px] md:text-sm font-black text-white tracking-widest"><?php echo Helpers::e($member['matricule']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="p-6 md:p-8 pt-4 border-t border-white/5 bg-white/[0.02] flex items-end justify-between">
                <div>
                    <div class="flex items-center gap-4 md:gap-6">
                        <div class="space-y-1">
                            <p class="text-[7px] md:text-[8px] font-black text-slate-600 uppercase tracking-widest">Date d'adhésion</p>
                            <p class="text-[9px] md:text-[10px] font-bold text-slate-400"><?php echo date('d / m / Y', strtotime($member['created_at'])); ?></p>
                        </div>
                        <div class="w-px h-6 bg-white/5"></div>
                        <div class="space-y-1">
                            <p class="text-[7px] md:text-[8px] font-black text-slate-600 uppercase tracking-widest">Validité</p>
                            <p class="text-[9px] md:text-[10px] font-bold text-slate-400 italic">Permanent</p>
                        </div>
                    </div>
                </div>

                <div class="relative group">
                    <div class="absolute inset-0 blur-xl opacity-0 group-hover:opacity-20 transition-all" style="background-color: <?php echo $primaryColor; ?>;"></div>
                    <div class="relative w-16 h-16 md:w-20 md:h-20 bg-white p-2 rounded-xl md:rounded-2xl shadow-2xl">
                        <img src="<?php echo $qrCodeUrl; ?>" class="w-full h-full">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php elseif ($cardStyle === 'classic'): ?>
    <div id="member-card" class="relative w-full max-w-[500px] aspect-[1.58/1] bg-white rounded-[40px] shadow-2xl overflow-hidden border border-slate-100 print:shadow-none print:m-0">
        <?php if ($cardBgImage): ?>
            <img src="<?php echo SITE_URL.'/'.$cardBgImage; ?>" class="absolute inset-0 w-full h-full object-cover opacity-10">
        <?php endif; ?>
        <div class="absolute top-0 left-0 w-full h-2" style="background-color: <?php echo $primaryColor; ?>;"></div>
        <div class="relative h-full p-6 md:p-10 flex flex-col">
            <div class="flex justify-between items-start mb-6 md:mb-10">
                <div class="flex items-center gap-4">
                     <div class="w-10 h-10 md:w-12 md:h-12 bg-slate-50 rounded-xl md:rounded-2xl flex items-center justify-center border border-slate-100" style="color: <?php echo $primaryColor; ?>;">
                        <i class="fas fa-church text-xl"></i>
                    </div>
                    <h2 class="text-slate-900 font-black text-lg md:text-xl leading-tight"><?php echo Helpers::e($siteName); ?></h2>
                </div>
                <img src="<?php echo $qrCodeUrl; ?>" class="w-12 h-12 md:w-16 md:h-16">
            </div>

            <div class="flex gap-6 md:gap-10">
                <div class="w-24 h-24 md:w-32 md:h-32 rounded-2xl md:rounded-3xl overflow-hidden border-4 border-slate-50 shadow-md">
                    <img src="<?php echo $member['photo'] ? SITE_URL . '/' . $member['photo'] : ''; ?>" class="w-full h-full object-cover bg-slate-100">
                </div>
                <div class="flex-1 space-y-2 md:space-y-4">
                    <h3 class="text-lg md:text-2xl font-black text-slate-900 uppercase"><?php echo Helpers::e($member['full_name']); ?></h3>
                    <p class="text-xs md:text-sm font-bold text-slate-500 uppercase tracking-widest"><?php echo Helpers::e($member['post'] ?? 'Membre'); ?></p>
                    <div class="pt-2 md:pt-4">
                         <p class="text-[8px] md:text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Matricule</p>
                         <p class="text-lg md:text-xl font-black tracking-widest" style="color: <?php echo $primaryColor; ?>;"><?php echo Helpers::e($member['matricule']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Minimal Style -->
    <div id="member-card" class="relative w-full max-w-[500px] aspect-[1.58/1] bg-slate-50 rounded-[30px] shadow-2xl overflow-hidden border border-slate-200 p-6 md:p-10">
         <?php if ($cardBgImage): ?>
            <img src="<?php echo SITE_URL.'/'.$cardBgImage; ?>" class="absolute inset-0 w-full h-full object-cover opacity-5 grayscale">
        <?php endif; ?>
         <div class="h-full flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <h2 class="font-black text-slate-400 text-[10px] md:text-sm tracking-widest uppercase"><?php echo Helpers::e($siteName); ?></h2>
                <div class="w-8 h-8 md:w-10 md:h-10 rounded-full" style="background-color: <?php echo $primaryColor; ?>;"></div>
            </div>
            
            <div class="flex items-center gap-6 md:gap-8">
                 <div class="w-20 h-20 md:w-24 md:h-24 rounded-full overflow-hidden grayscale">
                    <img src="<?php echo $member['photo'] ? SITE_URL . '/' . $member['photo'] : ''; ?>" class="w-full h-full object-cover bg-slate-100">
                </div>
                <div>
                     <h3 class="text-xl md:text-3xl font-light text-slate-950 uppercase"><?php echo Helpers::e($member['full_name']); ?></h3>
                     <p class="text-[10px] md:text-xs font-bold text-slate-400 tracking-widest mt-1 md:mt-2 uppercase"><?php echo Helpers::e($member['matricule']); ?></p>
                </div>
            </div>

            <div class="flex items-end justify-between">
                <div class="text-[8px] md:text-[10px] font-bold text-slate-300">
                    <p>MEMBER CARD</p>
                    <p>CELPA HUB v1.0</p>
                </div>
                <img src="<?php echo $qrCodeUrl; ?>" class="w-10 h-10 md:w-12 md:h-12 opacity-50">
            </div>
         </div>
    </div>
    <?php endif; ?>

    <!-- Instructions -->
    <p class="mt-12 text-slate-400 text-sm font-bold no-print">
        <i class="fas fa-lightbulb text-amber-500 mr-2"></i>
        Conseil: Pour un rendu optimal, réglez l'impression sur "Couleur" avec "Images d'arrière-plan" activées.
    </p>

</div>

<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
    #member-card {
        box-shadow: none !important;
        border: 1px solid #111 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}

/* Luxury Shine Effect */
#member-card::after {
    content: "";
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(
        45deg,
        transparent 0%,
        transparent 40%,
        rgba(255, 255, 255, 0.05) 50%,
        transparent 60%,
        transparent 100%
    );
    transform: rotate(25deg);
    animation: shine 10s infinite;
}

@keyframes shine {
    0% { transform: translate(-100%, -100%) rotate(25deg); }
    100% { transform: translate(100%, 100%) rotate(25deg); }
}
</style>

<?php include __DIR__ . '/../templates/footer.php'; ?>
