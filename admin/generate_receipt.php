<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$id = $_GET['id'] ?? 0;
$db = Database::getInstance();

$stmt = $db->prepare("
    SELECT c.*, m.full_name, m.matricule, m.photo, curr.code as currency_code, curr.symbol, u.full_name as recorder
    FROM cosej_contributions c
    JOIN members m ON c.member_id = m.id
    JOIN currencies curr ON c.currency_id = curr.id
    JOIN users u ON c.recorded_by = u.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$contribution = $stmt->fetch();

if (!$contribution) {
    die("Reçu introuvable.");
}

$siteName = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_name'")->fetchColumn() ?: 'CELPA-J';
$siteLogo = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'site_logo'")->fetchColumn();

// Unique URL for validation via QR
$validationUrl = SITE_URL . "/verify_cosej.php?ref=" . md5($contribution['id'] . 'cosej');
$qrCodeUrl = Helpers::qrCode($validationUrl, '150x150');

include __DIR__ . '/../templates/header.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-900 py-12 px-4 flex flex-col items-center">
    
    <!-- Action Bar -->
    <div class="mb-8 flex gap-4 no-print">
        <button onclick="window.print()" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-2xl shadow-xl shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center gap-2">
            <i class="fas fa-print"></i> Imprimer le Reçu
        </button>
        <button onclick="window.close()" class="px-8 py-4 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-2xl shadow-sm hover:bg-slate-50 transition-all">
            Fermer
        </button>
    </div>

    <!-- Receipt Design -->
    <div class="w-full max-w-3xl bg-white dark:bg-slate-950 p-8 md:p-16 rounded-[40px] shadow-2xl border border-slate-100 dark:border-slate-800 relative overflow-hidden print:shadow-none print:border-none print:m-0">
        
        <!-- Watermark -->
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none select-none">
             <i class="fas fa-church text-[400px]"></i>
        </div>

        <div class="relative flex flex-col h-full">
            <!-- Header -->
            <div class="flex flex-col md:flex-row justify-between items-start gap-8 border-b-2 border-slate-50 dark:border-slate-900 pb-12">
                <div class="flex items-center gap-6">
                    <div class="w-16 h-16 bg-amber-600 rounded-3xl flex items-center justify-center text-white shadow-xl shadow-amber-200 dark:shadow-none">
                        <i class="fas fa-hand-holding-heart text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-3xl font-black text-slate-900 dark:text-white uppercase leading-none"><?php echo Helpers::e($siteName); ?></h1>
                        <p class="text-xs font-black text-amber-600 uppercase tracking-[0.3em] mt-2">Reçu de Solidarité COSE-J</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-2">Référence Reçu</p>
                    <p class="text-lg font-black text-slate-900 dark:text-white">#CSJ-<?php echo date('Y', strtotime($contribution['created_at'])) . '-' . str_pad($contribution['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
            </div>

            <!-- Content Body -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-12 py-12">
                <!-- Member Info -->
                <div class="md:col-span-2 space-y-10">
                    <div class="flex items-center gap-6">
                        <div class="w-24 h-24 rounded-3xl overflow-hidden border-4 border-slate-50 dark:border-slate-800 shadow-lg">
                            <?php if($contribution['photo']): ?>
                                <img src="<?php echo SITE_URL.'/'.$contribution['photo']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div class="w-full h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-300">
                                    <i class="fas fa-user text-3xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Affilié</p>
                            <h3 class="text-2xl font-black text-slate-900 dark:text-white uppercase"><?php echo Helpers::e($contribution['full_name']); ?></h3>
                            <p class="text-sm font-bold text-amber-600 mt-1"><?php echo $contribution['matricule']; ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-8">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-3">Montant Versé</p>
                            <p class="text-3xl font-black text-slate-900 dark:text-white"><?php echo number_format($contribution['amount'], $contribution['symbol'] === '$' ? 2 : 0, '.', ' '); ?> <span class="text-lg opacity-40"><?php echo $contribution['symbol']; ?></span></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-3">Unités Acquises</p>
                            <div class="inline-flex items-center gap-3 px-6 py-2 bg-amber-600 text-white rounded-2xl shadow-lg shadow-amber-100 dark:shadow-none">
                                <i class="fas fa-star text-sm"></i>
                                <span class="text-xl font-black">+ <?php echo $contribution['units']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- QR Validation -->
                <div class="flex flex-col items-center justify-center p-8 bg-slate-50 dark:bg-slate-900 rounded-[32px]">
                    <p class="text-[8px] font-black text-slate-400 uppercase tracking-widest mb-4">Validation Digitale</p>
                    <div class="bg-white p-3 rounded-2xl shadow-sm ring-1 ring-slate-200 mb-4">
                        <img src="<?php echo $qrCodeUrl; ?>" class="w-24 h-24">
                    </div>
                    <p class="text-[8px] text-slate-500 font-bold text-center leading-relaxed">Scannez pour vérifier l'authenticité de cette opération financier.</p>
                </div>
            </div>

            <!-- Footer Details -->
            <div class="mt-auto pt-10 border-t border-slate-50 dark:border-slate-900 grid grid-cols-2 md:grid-cols-4 gap-6">
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Date</p>
                    <p class="text-sm font-black text-slate-800 dark:text-slate-200"><?php echo date('d / m / Y', strtotime($contribution['contribution_date'])); ?></p>
                </div>
                <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Heure</p>
                    <p class="text-sm font-black text-slate-800 dark:text-slate-200"><?php echo date('H:i', strtotime($contribution['created_at'])); ?></p>
                </div>
                 <div>
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Encaissé par</p>
                    <p class="text-sm font-black text-slate-800 dark:text-slate-200 uppercase"><?php echo Helpers::e($contribution['recorder']); ?></p>
                </div>
                <div class="text-right flex flex-col items-end">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Signature & Cachet</p>
                    <div class="w-24 h-12 border-b-2 border-slate-100 dark:border-slate-800 italic text-[10px] text-slate-300 mt-2">Digitally Signed</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Note -->
    <div class="mt-12 text-center no-print">
        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">© <?php echo date('Y'); ?> <?php echo Helpers::e($siteName); ?> Digital Hub - Document Officiel Scurisé</p>
    </div>
</div>

<style>
@media print {
    body { background: white !important; }
    .no-print { display: none !important; }
    .print\:shadow-none { box-shadow: none !important; }
    .print\:border-none { border: none !important; }
    .print\:m-0 { margin: 0 !important; }
}
</style>

<?php 
include __DIR__ . '/../templates/footer.php';
?>
