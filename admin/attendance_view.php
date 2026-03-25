<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'protocole', 'admin']);

$db = Database::getInstance();
$eventId = $_GET['id'] ?? null;

if (!$eventId) {
    header("Location: events.php");
    exit;
}

// Fetch Event Details
$event = $db->prepare("SELECT * FROM events WHERE id = ?");
$event->execute([$eventId]);
$event = $event->fetch();

if (!$event) {
    header("Location: events.php");
    exit;
}

// Fetch Attendees
$attendees = $db->prepare("
    SELECT a.*, m.full_name, m.matricule, m.photo, m.phone as member_phone
    FROM attendance a
    LEFT JOIN members m ON a.member_id = m.id
    WHERE a.event_id = ?
    ORDER BY a.scan_time DESC
");
$attendees->execute([$eventId]);
$attendees = $attendees->fetchAll();

$pageTitle = "Détails de Présence - " . $event['title'];
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Header with Stats -->
    <div class="relative overflow-hidden bg-slate-900 rounded-[48px] p-10 md:p-16 text-white">
        <!-- Background Decoration -->
        <div class="absolute top-0 right-0 w-1/3 h-full bg-gradient-to-l from-indigo-500/20 to-transparent"></div>
        <div class="absolute -bottom-20 -right-20 w-80 h-80 bg-indigo-600/30 rounded-full blur-[100px]"></div>
        
        <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-10">
            <div class="space-y-4 max-w-2xl">
                <a href="events.php" class="inline-flex items-center gap-2 text-indigo-400 font-bold text-xs uppercase tracking-widest hover:text-white transition-all">
                    <i class="fas fa-arrow-left"></i> Retour au registre
                </a>
                <h1 class="text-4xl md:text-5xl font-black tracking-tight"><?php echo Helpers::e($event['title']); ?></h1>
                <div class="flex flex-wrap gap-4 items-center">
                    <span class="px-4 py-2 bg-white/10 backdrop-blur-md rounded-xl text-xs font-black uppercase tracking-widest border border-white/10">
                        <i class="fas fa-calendar-alt mr-2"></i> <?php echo date('d F Y', strtotime($event['event_date'])); ?>
                    </span>
                    <span class="px-4 py-2 bg-indigo-500 rounded-xl text-xs font-black uppercase tracking-widest">
                        <?php echo Helpers::e($event['type']); ?>
                    </span>
                </div>
                <?php if ($event['description']): ?>
                <div class="mt-6 text-slate-300 font-medium prose prose-invert line-clamp-2">
                    <?php echo $event['description']; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 gap-6 w-full lg:w-auto">
                <div class="bg-white/5 backdrop-blur-xl border border-white/10 p-8 rounded-[36px] min-w-[160px]">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Présences</p>
                    <p class="text-4xl font-black"><?php echo count($attendees); ?></p>
                </div>
                <?php 
                    $members = array_filter($attendees, fn($a) => $a['participant_type'] === 'member');
                    $visitors = array_filter($attendees, fn($a) => $a['participant_type'] === 'visitor');
                ?>
                <div class="bg-indigo-500/10 backdrop-blur-xl border border-indigo-500/20 p-8 rounded-[36px] min-w-[160px]">
                    <p class="text-[10px] font-black text-indigo-300 uppercase tracking-widest mb-2">Membres</p>
                    <p class="text-4xl font-black text-indigo-400"><?php echo count($members); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance List -->
    <div class="bg-white dark:bg-slate-900 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-10 border-b border-slate-50 dark:border-slate-800 flex justify-between items-center">
            <h3 class="text-2xl font-black text-slate-900 dark:text-white">Liste des Présents</h3>
            <div class="flex gap-4">
                <button onclick="window.print()" class="px-6 py-3 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-bold rounded-2xl hover:bg-slate-100 transition-all flex items-center gap-2">
                    <i class="fas fa-print"></i> Imprimer
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-10 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Membre / Participant</th>
                        <th class="px-10 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Type</th>
                        <th class="px-10 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Heure de Scan</th>
                        <th class="px-10 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php if (empty($attendees)): ?>
                        <tr>
                            <td colspan="4" class="px-10 py-20 text-center">
                                <div class="flex flex-col items-center opacity-30">
                                    <i class="fas fa-users-slash text-6xl mb-4"></i>
                                    <p class="font-bold text-xl uppercase tracking-widest">Aucune présence enregistrée</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($attendees as $a): ?>
                    <tr class="group hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-all">
                        <td class="px-10 py-6">
                            <div class="flex items-center gap-5">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-800 overflow-hidden border-4 border-white dark:border-slate-700 shadow-sm">
                                    <?php if ($a['photo']): ?>
                                        <img src="<?php echo SITE_URL; ?>/<?php echo $a['photo']; ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-slate-300 dark:text-slate-600">
                                            <i class="fas fa-user text-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="text-base font-black text-slate-900 dark:text-white">
                                        <?php echo Helpers::e($a['full_name'] ?? $a['visitor_name']); ?>
                                    </p>
                                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">
                                        <?php echo $a['matricule'] ? Helpers::e($a['matricule']) : ($a['visitor_phone'] ? Helpers::e($a['visitor_phone']) : 'Visiteur Inconnu'); ?>
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-10 py-6">
                            <span class="px-4 py-1.5 <?php echo $a['participant_type'] === 'member' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600' : 'bg-amber-50 dark:bg-amber-900/20 text-amber-600'; ?> text-[10px] font-black uppercase tracking-widest rounded-full">
                                <?php echo $a['participant_type'] === 'member' ? 'Membre' : 'Visiteur'; ?>
                            </span>
                        </td>
                        <td class="px-10 py-6">
                            <p class="text-sm font-bold text-slate-600 dark:text-slate-400">
                                <i class="far fa-clock mr-2 opacity-50"></i> <?php echo date('H:i:s', strtotime($a['scan_time'])); ?>
                            </p>
                        </td>
                        <td class="px-10 py-6 text-right">
                             <span class="inline-flex items-center gap-2 text-emerald-500 font-black text-[10px] uppercase tracking-widest">
                                <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span> Présent
                             </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
