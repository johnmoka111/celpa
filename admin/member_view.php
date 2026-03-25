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

$pageTitle = "Profil de " . $member['full_name'];
include __DIR__ . '/../templates/dashboard_layout.php';

// Fetch COSE-J Data
$cosejUnits = $db->prepare("SELECT SUM(units) FROM cosej_contributions WHERE member_id = ? AND status = 'validated'");
$cosejUnits->execute([$id]);
$totalUnits = $cosejUnits->fetchColumn() ?: 0;

// Fetch Attendance History
$attendance = $db->prepare("
    SELECT a.*, e.title, e.event_date 
    FROM attendance a 
    JOIN events e ON a.event_id = e.id 
    WHERE a.member_id = ? 
    ORDER BY e.event_date DESC LIMIT 5
");
$attendance->execute([$id]);
$attendanceHistory = $attendance->fetchAll();

// Fetch Finance Overview
$finance = $db->prepare("
    SELECT SUM(amount) as total, curr.code 
    FROM transactions t 
    JOIN currencies curr ON t.currency_id = curr.id 
    WHERE t.description LIKE ? 
    GROUP BY curr.code
");
$finance->execute(["%" . $member['matricule'] . "%"]);
$payments = $finance->fetchAll(PDO::FETCH_KEY_PAIR);

// Generate QR Code Data
$verificationUrl = SITE_URL . "/verify.php?matricule=" . $member['matricule'];
$qrCodeUrl = Helpers::qrCode($verificationUrl, '200x200');
?>

<div class="space-y-10">
    <!-- Header Card -->
    <div class="bg-white rounded-[48px] shadow-sm border border-slate-100 overflow-hidden">
        <div class="h-48 bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600"></div>
        <div class="px-10 pb-10">
            <div class="relative flex flex-col md:flex-row items-end gap-8 -mt-20">
                <div class="w-48 h-48 rounded-[48px] bg-white p-2 shadow-xl ring-1 ring-slate-100">
                    <div class="w-full h-full rounded-[40px] overflow-hidden bg-slate-50">
                        <?php if ($member['photo']): ?>
                            <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-slate-300">
                                <i class="fas fa-user text-6xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="flex-1 pb-4">
                    <div class="flex flex-wrap items-center gap-4">
                        <h1 class="text-4xl font-black text-slate-900 tracking-tight"><?php echo Helpers::e($member['full_name']); ?></h1>
                        <span class="px-4 py-2 bg-indigo-50 text-indigo-600 text-[10px] font-black uppercase tracking-widest rounded-full">
                            <?php echo Helpers::e($member['matricule']); ?>
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-6 mt-4 text-slate-500 font-bold">
                        <div class="flex items-center gap-2">
                             <i class="fas fa-briefcase text-indigo-400"></i>
                             <span><?php echo Helpers::e($member['post'] ?? 'Membre'); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                             <i class="fas fa-map-marker-alt text-red-400"></i>
                             <span><?php echo Helpers::e($member['address'] ?? 'Adresse non spécifiée'); ?></span>
                        </div>
                        <div class="flex items-center gap-2">
                             <i class="fas fa-calendar-alt text-emerald-400"></i>
                             <span>Inscrit le <?php echo date('d M Y', strtotime($member['created_at'])); ?></span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4 pb-4">
                    <button onclick="window.print()" class="w-14 h-14 bg-slate-100 text-slate-600 rounded-2xl flex items-center justify-center hover:bg-slate-200 transition-all shadow-sm">
                        <i class="fas fa-print"></i>
                    </button>
                    <a href="member_edit.php?id=<?php echo $member['id']; ?>" class="px-8 py-4 bg-indigo-600 text-white font-extrabold rounded-2xl shadow-lg shadow-indigo-200 hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0 transition-all flex items-center gap-3">
                        <i class="fas fa-edit"></i>
                        Modifier
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
        
        <!-- Identity Card (Preview) -->
        <div class="lg:col-span-1">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6 px-4">Carte Numérique</h3>
            <div class="relative group perspective">
                <!-- Premium Card Design -->
                <div class="w-full aspect-[1.58/1] bg-slate-900 rounded-[32px] overflow-hidden shadow-2xl shadow-indigo-500/10 transition-all transform group-hover:rotate-1 group-hover:-translate-y-2">
                    <!-- Background Design -->
                    <div class="absolute inset-0 opacity-20">
                        <div class="absolute top-0 right-0 w-64 h-64 bg-indigo-500 rounded-full blur-3xl -mr-32 -mt-32"></div>
                        <div class="absolute bottom-0 left-0 w-64 h-64 bg-purple-500 rounded-full blur-3xl -ml-32 -mb-32"></div>
                    </div>
                    
                    <div class="relative h-full p-8 flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-indigo-600">
                                    <i class="fas fa-church text-lg"></i>
                                </div>
                                <div class="text-white">
                                    <p class="font-black text-sm leading-tight">CELPA-J</p>
                                    <p class="text-[8px] font-bold tracking-widest uppercase opacity-60">Digital Hub</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest">Membre Officiel</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-6">
                            <div class="w-24 h-24 rounded-2xl overflow-hidden ring-4 ring-slate-800/50 shadow-2xl">
                                 <?php if ($member['photo']): ?>
                                    <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full bg-slate-800 flex items-center justify-center text-slate-600">
                                        <i class="fas fa-user text-3xl"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xl font-black text-white truncate leading-tight"><?php echo Helpers::e($member['full_name']); ?></p>
                                <p class="text-[10px] font-bold text-indigo-400 uppercase tracking-[0.2em] mt-2"><?php echo Helpers::e($member['post'] ?? 'Membre'); ?></p>
                                <p class="text-xs font-bold text-slate-500 mt-4 leading-none">Matricule</p>
                                <p class="text-lg font-black text-white tracking-widest"><?php echo Helpers::e($member['matricule']); ?></p>
                            </div>
                        </div>

                        <div class="flex items-end justify-between border-t border-slate-800/50 pt-4">
                            <div class="text-[9px] font-bold text-slate-600 space-y-1">
                                <p>Validité: À vie</p>
                                <p>Delivrée par: CELPA Hub</p>
                            </div>
                            <div class="w-16 h-16 bg-white p-1 rounded-lg">
                                <img src="<?php echo $qrCodeUrl; ?>" class="w-full h-full">
                            </div>
                        </div>
                    </div>
                </div>
                <p class="text-center text-slate-400 text-xs font-bold mt-6 italic">Scannez le QR code pour vérifier l'identité</p>
            </div>
        </div>

        <!-- Personal Info -->
        <div class="lg:col-span-2 space-y-10">
            <!-- Stats Summary -->
            <div class="grid grid-cols-2 gap-6">
                <div class="bg-amber-50 p-6 rounded-[32px] border border-amber-100 flex flex-col justify-center">
                    <p class="text-[9px] font-black text-amber-600 uppercase tracking-widest mb-1">Carnet COSE-J</p>
                    <p class="text-3xl font-black text-amber-700"><?php echo $totalUnits; ?> <span class="text-sm">Unités</span></p>
                </div>
                <div class="bg-emerald-50 p-6 rounded-[32px] border border-emerald-100 flex flex-col justify-center">
                    <p class="text-[9px] font-black text-emerald-600 uppercase tracking-widest mb-1">Cotisations</p>
                    <p class="text-xl font-black text-emerald-700">
                        <?php echo number_format($payments['CDF'] ?? 0, 0, '.', ' '); ?> <span class="text-[10px]">FC</span>
                        <span class="mx-1 text-emerald-300">/</span>
                        <?php echo number_format($payments['USD'] ?? 0, 0); ?> <span class="text-[10px]">$</span>
                    </p>
                </div>
            </div>

            <div class="bg-white p-10 rounded-[48px] shadow-sm border border-slate-100">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-10 flex items-center gap-3">
                    <i class="fas fa-info-circle text-indigo-500"></i>
                    Fiche d'Information
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    <div class="space-y-8">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Genre</p>
                            <p class="text-lg font-bold text-slate-900"><?php echo ($member['gender'] ?? 'M') === 'M' ? 'Masculin' : 'Féminin'; ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Date de Naissance</p>
                            <p class="text-lg font-bold text-slate-900"><?php echo !empty($member['dob']) ? date('d M Y', strtotime($member['dob'])) : 'Non renseignée'; ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Adresse Email</p>
                            <p class="text-lg font-bold text-slate-900"><?php echo Helpers::e($member['email'] ?? 'Non renseigné'); ?></p>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Nom du Père</p>
                            <p class="text-lg font-bold text-slate-900"><?php echo Helpers::e($member['father_name'] ?? '-'); ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Nom de la Mère</p>
                            <p class="text-lg font-bold text-slate-900"><?php echo Helpers::e($member['mother_name'] ?? '-'); ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Urgence</p>
                            <div class="p-4 bg-red-50 rounded-2xl border border-red-100 mt-2">
                                <p class="text-red-700 font-black text-sm"><?php echo Helpers::e($member['emergency_contact'] ?? 'Inconnu'); ?></p>
                                <p class="text-red-500 font-bold text-xs mt-1"><?php echo Helpers::e($member['emergency_phone'] ?? '-'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance History -->
            <div class="bg-white p-10 rounded-[48px] shadow-sm border border-slate-100">
                <div class="flex items-center justify-between mb-8 px-2">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] flex items-center gap-3">
                        <i class="fas fa-calendar-check text-rose-500"></i>
                        Présences Récentes
                    </h3>
                </div>
                
                <?php if (empty($attendanceHistory)): ?>
                <div class="flex flex-col items-center justify-center py-10 opacity-30">
                    <i class="fas fa-stream text-4xl mb-4"></i>
                    <p class="font-bold">Aucune présence enregistrée.</p>
                </div>
                <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($attendanceHistory as $att): ?>
                    <div class="flex items-center justify-between p-6 bg-slate-50 rounded-3xl border border-slate-100 group hover:bg-white hover:shadow-xl transition-all">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white rounded-2xl flex items-center justify-center text-rose-500 shadow-sm">
                                <i class="fas fa-check-double"></i>
                            </div>
                            <div>
                                <p class="font-black text-slate-900"><?php echo Helpers::e($att['title']); ?></p>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1"><?php echo date('d F Y', strtotime($att['event_date'])); ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full uppercase tracking-widest">Présent</span>
                            <p class="text-[10px] text-slate-400 font-bold mt-2 italic"><?php echo date('H:i', strtotime($att['scan_time'])); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.perspective {
    perspective: 1000px;
}
</style>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
