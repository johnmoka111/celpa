<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$matricule = $_GET['matricule'] ?? '';
$member = null;
$error = '';

if ($matricule) {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM members WHERE matricule = ?");
    $stmt->execute([$matricule]);
    $member = $stmt->fetch();
    
    if (!$member) {
        $error = "Aucun membre trouvé avec le matricule " . Helpers::e($matricule);
    }
}

$pageTitle = "Vérification d'Identité";
include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="bg-slate-50 dark:bg-slate-950 min-h-screen pb-32">
    <div class="container mx-auto px-6 py-20 flex flex-col items-center">
        <div class="w-full max-w-2xl">
            <!-- Header -->
            <div class="text-center mb-16 px-4">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-indigo-600 text-white rounded-2xl mb-6 shadow-xl shadow-indigo-200 dark:shadow-none">
                    <i class="fas fa-shield-check text-2xl"></i>
                </div>
                <h1 class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">Vérification Officielle</h1>
                <p class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-widest text-[10px] mt-4">Pôle de Sécurité du Hub Digital</p>
            </div>

            <?php if ($member): ?>
                <!-- Verification Result -->
                <div class="bg-white dark:bg-slate-900 rounded-[48px] shadow-2xl overflow-hidden border border-slate-100 dark:border-slate-800 animate-fade-in">
                    <div class="p-1 text-center bg-emerald-500 text-white text-[10px] font-black uppercase tracking-[0.3em] py-4">
                        <i class="fas fa-check-circle mr-2"></i> Identité Authentifiée
                    </div>
                    
                    <div class="p-10 md:p-16 flex flex-col items-center">
                        <div class="w-48 h-48 rounded-[48px] overflow-hidden mb-10 ring-8 ring-emerald-50 dark:ring-emerald-900/20 shadow-inner group">
                            <?php if ($member['photo']): ?>
                                <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full bg-slate-50 dark:bg-slate-800 flex items-center justify-center text-slate-300 dark:text-slate-700">
                                    <i class="fas fa-user text-6xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <h2 class="text-4xl font-black text-slate-900 dark:text-white text-center leading-tight mb-4"><?php echo Helpers::e($member['full_name']); ?></h2>
                        <span class="px-6 py-2 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 font-black rounded-xl text-lg tracking-widest uppercase mb-12">
                            <?php echo Helpers::e($member['matricule']); ?>
                        </span>

                        <div class="w-full grid grid-cols-2 gap-10 pt-10 border-t border-slate-50 dark:border-slate-800">
                            <div class="text-center">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Qualité</p>
                                <p class="text-lg font-black text-slate-900 dark:text-white"><?php echo Helpers::e($member['post'] ?? 'Membre'); ?></p>
                            </div>
                            <div class="text-center">
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Sexe</p>
                                <p class="text-lg font-black text-slate-900 dark:text-white"><?php echo $member['gender'] === 'M' ? 'Masculin' : 'Féminin'; ?></p>
                            </div>
                            <div class="text-center col-span-2">
                                <div class="inline-flex flex-col items-center">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Statut Certifié</p>
                                    <span class="px-8 py-3 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 text-xs font-black uppercase tracking-[0.2em] rounded-full ring-2 ring-emerald-50 dark:ring-emerald-900/50">
                                        <?php echo strtoupper($member['status'] ?? 'ACTIF'); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-8 bg-slate-50 dark:bg-slate-800/50 text-center">
                        <p class="text-xs font-bold text-slate-400 italic">Ce certificat est dynamiquement généré et audité par CELPA-J Hub.</p>
                    </div>
                </div>
                
                <div class="mt-12 flex justify-center">
                    <a href="verify.php" class="px-10 py-4 bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-black uppercase tracking-widest text-xs rounded-2xl shadow-xl hover:-translate-y-1 transition-all">
                        Vérifier un autre membre
                    </a>
                </div>

            <?php else: ?>
                <!-- Form -->
                <div class="bg-white dark:bg-slate-900 rounded-[50px] shadow-2xl p-10 md:p-20 border border-slate-100 dark:border-slate-800 text-center relative overflow-hidden">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-indigo-500/5 rounded-full blur-3xl"></div>
                    
                    <?php if ($error): ?>
                        <div class="mb-12 p-8 bg-red-50 dark:bg-red-900/20 rounded-3xl border border-red-100 dark:border-red-900/30 animate-shake">
                            <i class="fas fa-exclamation-triangle text-3xl text-red-500 mb-4 block"></i>
                            <p class="text-red-700 dark:text-red-400 font-black"><?php echo $error; ?></p>
                        </div>
                    <?php endif; ?>

                    <h2 class="text-3xl font-black text-slate-900 dark:text-white mb-6">Identification par Matricule</h2>
                    <p class="text-slate-500 dark:text-slate-400 font-medium mb-12">Saisissez le code matricule au dos de la carte physique ou scannez le QR code.</p>
                    
                    <form action="verify.php" method="GET" class="space-y-8">
                        <div class="relative">
                            <input type="text" name="matricule" required placeholder="CLP-2026-XXXX"
                                class="w-full px-10 py-6 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-[32px] font-black text-2xl text-center text-slate-900 dark:text-white focus:outline-none focus:ring-8 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all uppercase placeholder:text-slate-200 dark:placeholder:text-slate-700">
                        </div>
                        
                        <div class="flex flex-col md:flex-row gap-4">
                            <button type="submit" class="flex-1 py-5 bg-indigo-600 text-white font-black text-lg rounded-3xl shadow-xl shadow-indigo-100 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center justify-center gap-4 group">
                                <i class="fas fa-search group-hover:scale-125 transition-transform"></i>
                                Vérifier l'Identité
                            </button>
                            <button type="button" id="btn-scan" class="py-5 px-10 bg-slate-900 dark:bg-slate-700 text-white font-black text-lg rounded-3xl shadow-xl hover:bg-slate-800 transition-all flex items-center justify-center gap-4">
                                <i class="fas fa-qrcode"></i>
                                Scanner
                            </button>
                        </div>
                    </form>
                    
                    <div id="reader" class="mt-8 rounded-3xl overflow-hidden hidden" style="width: 100%"></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
    const btnScan = document.getElementById('btn-scan');
    if (btnScan) {
        btnScan.onclick = function() {
            const reader = document.getElementById('reader');
            reader.classList.remove('hidden');
            
            const html5QrCode = new Html5Qrcode("reader");
            const config = { fps: 10, qrbox: { width: 250, height: 250 } };

            html5QrCode.start({ facingMode: "environment" }, config, (decodedText) => {
                try {
                    const url = new URL(decodedText);
                    const mat = url.searchParams.get("matricule");
                    if (mat) {
                        window.location.href = `verify.php?matricule=${mat}`;
                    } else {
                        alert("QR Code invalide pour le Hub CELPA-J");
                    }
                } catch(e) {
                    // Fallback for raw matricule scan
                    window.location.href = `verify.php?matricule=${decodedText}`;
                }
                html5QrCode.stop();
            });
        };
    }
</script>

<style>
@keyframes fade-in {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in {
    animation: fade-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}
.animate-shake {
    animation: shake 0.4s ease-in-out;
}
</style>

<?php include __DIR__ . '/templates/footer.php'; ?>
