<?php
require_once __DIR__ . '/../init.php';
use Core\Auth; use Core\Database; use Core\Helpers;

Auth::requireRole(['protocole']);
$db = Database::getInstance();
$user_name = $_SESSION['user_full_name'];

$totalEvents    = $db->query("SELECT COUNT(*) FROM events")->fetchColumn();
$todayAttend    = $db->query("SELECT COUNT(*) FROM attendance WHERE DATE(scan_time)=CURDATE()")->fetchColumn();
$thisMonthAtt   = $db->query("SELECT COUNT(*) FROM attendance WHERE MONTH(scan_time)=MONTH(NOW()) AND YEAR(scan_time)=YEAR(NOW())")->fetchColumn();
$upcomingEvents = $db->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 3")->fetchAll();

$recentEvents = $db->query("
    SELECT e.*, COUNT(a.id) as attendance_count
    FROM events e
    LEFT JOIN attendance a ON a.event_id = e.id
    GROUP BY e.id
    ORDER BY e.event_date DESC LIMIT 6
")->fetchAll();

$pageTitle = "Tableau de Bord — Protocole";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Welcome -->
    <div class="relative overflow-hidden bg-gradient-to-r from-rose-600 to-red-600 rounded-[48px] p-10 md:p-14 text-white">
        <div class="absolute -right-10 -top-10 w-72 h-72 bg-white/5 rounded-full blur-2xl"></div>
        <div class="relative z-10">
            <p class="text-[10px] font-black uppercase tracking-[0.4em] text-rose-200 mb-2">Protocole & Présences</p>
            <h1 class="text-3xl md:text-4xl font-black tracking-tight"><?php echo Helpers::e($user_name); ?></h1>
            <p class="text-rose-100 font-medium mt-2">Chef de Protocole — CELPA-J Digital Hub</p>
            <div class="mt-8 flex flex-wrap gap-4">
                <a href="events.php" class="px-6 py-3 bg-white text-rose-700 font-black rounded-2xl text-sm hover:scale-105 transition-all shadow-xl">
                    <i class="fas fa-calendar-plus mr-2"></i>Nouvel Événement
                </a>
                <a href="attendance_scan.php" class="px-6 py-3 bg-white/20 border border-white/30 text-white font-black rounded-2xl text-sm hover:bg-white/30 transition-all">
                    <i class="fas fa-qrcode mr-2"></i>Scanner Présences
                </a>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
        <?php $stats = [
            ['label'=>'Total Événements', 'value'=>$totalEvents, 'icon'=>'fa-calendar-alt', 'color'=>'rose'],
            ['label'=>'Présences Auj.', 'value'=>$todayAttend, 'icon'=>'fa-user-check', 'color'=>'emerald'],
            ['label'=>'Ce Mois-ci', 'value'=>$thisMonthAtt, 'icon'=>'fa-chart-line', 'color'=>'amber'],
            ['label'=>'À venir', 'value'=>count($upcomingEvents), 'icon'=>'fa-calendar-day', 'color'=>'indigo'],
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

    <!-- Upcoming Events -->
    <?php if(!empty($upcomingEvents)): ?>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach($upcomingEvents as $ev): ?>
        <div class="bg-gradient-to-br from-indigo-600 to-purple-700 text-white p-8 rounded-[32px] shadow-xl shadow-indigo-200 dark:shadow-none relative overflow-hidden">
            <div class="absolute -bottom-4 -right-4 w-24 h-24 bg-white/10 rounded-full"></div>
            <p class="text-[9px] font-black uppercase tracking-widest text-indigo-200 mb-2"><?php echo Helpers::e($ev['type']); ?></p>
            <h3 class="text-lg font-black"><?php echo Helpers::e($ev['title']); ?></h3>
            <p class="text-indigo-200 font-bold mt-3 text-sm"><?php echo date('d F Y', strtotime($ev['event_date'])); ?></p>
            <a href="attendance_scan.php?event=<?php echo $ev['id']; ?>" class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-white/20 rounded-xl text-xs font-black hover:bg-white/30 transition-all">
                <i class="fas fa-qrcode"></i> Scanner
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Recent Events Table -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex justify-between items-center">
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Derniers Événements</h2>
            <a href="events.php" class="text-[10px] font-black text-indigo-600 uppercase tracking-widest">Tous →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Événement</th>
                        <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Type</th>
                        <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Date</th>
                        <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Présences</th>
                        <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php foreach($recentEvents as $ev): ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all">
                        <td class="px-8 py-4 text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($ev['title']); ?></td>
                        <td class="px-8 py-4 text-xs font-bold text-slate-500"><?php echo Helpers::e($ev['type']); ?></td>
                        <td class="px-8 py-4 text-xs font-bold text-slate-500"><?php echo date('d/m/Y', strtotime($ev['event_date'])); ?></td>
                        <td class="px-8 py-4 text-center">
                            <span class="px-3 py-1 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 text-xs font-black rounded-full"><?php echo $ev['attendance_count']; ?></span>
                        </td>
                        <td class="px-8 py-4 text-right">
                            <a href="attendance_view.php?id=<?php echo $ev['id']; ?>" class="w-8 h-8 bg-slate-100 dark:bg-slate-800 rounded-xl inline-flex items-center justify-center text-slate-400 hover:bg-rose-600 hover:text-white transition-all text-xs">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php'; ?>
