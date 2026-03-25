<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$pageTitle = "Tableau de Bord";
include __DIR__ . '/../templates/dashboard_layout.php';

// Fetch some basic stats for the dashboard
$db = Database::getInstance();

// Stats counters
$memberCount = $db->query("SELECT COUNT(*) FROM members")->fetchColumn();
$recentPosts = $db->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn();
$todayAttendance = $db->query("SELECT COUNT(*) FROM attendance WHERE DATE(scan_time) = CURDATE()")->fetchColumn();

// Treasury Calculation
$exchangeRate = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'current_exchange_rate'")->fetchColumn() ?: 2800;

$totalCDFIn = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'CDF') AND type = 'income'")->fetchColumn() ?: 0;
$totalCDFOut = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'CDF') AND type = 'expense'")->fetchColumn() ?: 0;
$totalUSDIn = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'USD') AND type = 'income'")->fetchColumn() ?: 0;
$totalUSDOut = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'USD') AND type = 'expense'")->fetchColumn() ?: 0;

$globalBalanceCDF = ($totalCDFIn - $totalCDFOut) + (($totalUSDIn - $totalUSDOut) * $exchangeRate);

// Recent Activities
$activities = $db->query("
    SELECT l.*, u.full_name 
    FROM system_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC LIMIT 5
")->fetchAll();
?><script>const exchangeRate = <?php echo $exchangeRate; ?>;</script>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">
    <!-- Stat Card 1 -->
    <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 transition-all hover:shadow-xl hover:shadow-indigo-500/5 group">
        <div class="flex items-start justify-between">
            <div class="w-16 h-16 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-[24px] flex items-center justify-center text-2xl group-hover:bg-indigo-600 group-hover:text-white transition-all">
                <i class="fas fa-users"></i>
            </div>
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-black text-emerald-500 bg-emerald-50 dark:bg-emerald-900/20 px-3 py-1.5 rounded-full uppercase tracking-widest">+12%</span>
            </div>
        </div>
        <div class="mt-8">
            <h3 class="text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-[0.2em]">Total Membres</h3>
            <p class="text-4xl font-black text-slate-900 dark:text-white mt-2"><?php echo $memberCount; ?></p>
        </div>
    </div>

    <!-- Stat Card 2 -->
    <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 transition-all hover:shadow-xl hover:shadow-emerald-500/5 group">
        <div class="flex items-start justify-between">
            <div class="w-16 h-16 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-[24px] flex items-center justify-center text-2xl group-hover:bg-emerald-600 group-hover:text-white transition-all">
                <i class="fas fa-wallet"></i>
            </div>
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-black text-slate-400 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 rounded-full uppercase tracking-widest"><?php echo number_format($exchangeRate, 0); ?> FC/$</span>
            </div>
        </div>
        <div class="mt-8">
            <h3 class="text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-[0.2em]">Trésorerie Global (CDF)</h3>
            <p class="text-3xl font-black text-slate-900 dark:text-white mt-2"><?php echo number_format($globalBalanceCDF, 0, '.', ' '); ?></p>
        </div>
    </div>

    <!-- Stat Card 3 -->
    <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 transition-all hover:shadow-xl hover:shadow-amber-500/5 group">
        <div class="flex items-start justify-between">
            <div class="w-16 h-16 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-[24px] flex items-center justify-center text-2xl group-hover:bg-amber-600 group-hover:text-white transition-all">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-black text-slate-400 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 rounded-full uppercase tracking-widest">En Ligne</span>
            </div>
        </div>
        <div class="mt-8">
            <h3 class="text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-[0.2em]">Actualités</h3>
            <p class="text-4xl font-black text-slate-900 dark:text-white mt-2"><?php echo $recentPosts; ?></p>
        </div>
    </div>

    <!-- Stat Card 4 -->
    <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 transition-all hover:shadow-xl hover:shadow-cyan-500/5 group">
        <div class="flex items-start justify-between">
            <div class="w-16 h-16 bg-cyan-50 dark:bg-cyan-900/30 text-cyan-600 dark:text-cyan-400 rounded-[24px] flex items-center justify-center text-2xl group-hover:bg-cyan-600 group-hover:text-white transition-all">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="flex flex-col items-end">
                <span class="text-[10px] font-black text-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 px-3 py-1.5 rounded-full uppercase tracking-widest">Aujourd'hui</span>
            </div>
        </div>
        <div class="mt-8">
            <h3 class="text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-[0.2em]">Présences</h3>
            <p class="text-4xl font-black text-slate-900 dark:text-white mt-2"><?php echo $todayAttendance; ?></p>
        </div>
    </div>
</div>

<div class="mt-10 grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Revenue Chart -->
    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 p-10 flex flex-col">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h2 class="text-2xl font-black text-slate-900 dark:text-white tracking-tight">Flux de Trésorerie</h2>
                <p class="text-sm font-bold text-slate-400 mt-1">Évolution des entrées et sorties (7 derniers jours)</p>
            </div>
            <div class="flex gap-2">
                <div class="flex items-center gap-2 px-4 py-2 bg-emerald-50 dark:bg-emerald-900/20 rounded-xl">
                    <span class="w-2 h-2 bg-emerald-500 rounded-full"></span>
                    <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest">Entrées</span>
                </div>
                <div class="flex items-center gap-2 px-4 py-2 bg-red-50 dark:bg-red-900/20 rounded-xl">
                    <span class="w-2 h-2 bg-red-500 rounded-full"></span>
                    <span class="text-[10px] font-black text-red-600 uppercase tracking-widest">Sorties</span>
                </div>
            </div>
        </div>
        <div class="flex-1 mt-auto">
            <canvas id="revenueChart" height="280"></canvas>
        </div>
    </div>

    <!-- Right Sidebar on Dashboard -->
    <div class="space-y-8">
        <!-- Quick Actions Card -->
        <div class="bg-white dark:bg-slate-900 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden p-10">
            <h2 class="text-xl font-black text-slate-900 dark:text-white mb-8">Actions Rapides</h2>
            <div class="space-y-3">
                <a href="members.php" class="flex items-center gap-4 p-5 rounded-3xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-900 dark:hover:bg-indigo-600 hover:text-white transition-all group">
                    <div class="w-12 h-12 bg-white dark:bg-slate-800 rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400 shadow-sm group-hover:scale-110 transition-all">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <p class="font-black text-sm">Nouveau Membre</p>
                        <p class="text-[10px] font-bold opacity-40 group-hover:opacity-100">Secrétariat</p>
                    </div>
                </a>
                <a href="finance.php" class="flex items-center gap-4 p-5 rounded-3xl bg-slate-50 dark:bg-slate-800/50 hover:bg-emerald-600 hover:text-white transition-all group">
                    <div class="w-12 h-12 bg-white dark:bg-slate-800 rounded-2xl flex items-center justify-center text-emerald-600 dark:text-emerald-400 shadow-sm group-hover:scale-110 transition-all">
                        <i class="fas fa-hand-holding-usd"></i>
                    </div>
                    <div>
                        <p class="font-black text-sm">Nouveau Paiement</p>
                        <p class="text-[10px] font-bold opacity-40 group-hover:opacity-100">Caisse</p>
                    </div>
                </a>
                <a href="cosej.php" class="flex items-center gap-4 p-5 rounded-3xl bg-slate-50 dark:bg-slate-800/50 hover:bg-amber-600 hover:text-white transition-all group">
                    <div class="w-12 h-12 bg-white dark:bg-slate-800 rounded-2xl flex items-center justify-center text-amber-600 dark:text-amber-400 shadow-sm group-hover:scale-110 transition-all">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div>
                        <p class="font-black text-sm">COSE-J Digital</p>
                        <p class="text-[10px] font-bold opacity-40 group-hover:opacity-100">Solidarité</p>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- Activity Mini Feed -->
        <div class="bg-indigo-900 rounded-[48px] p-10 text-white shadow-xl shadow-indigo-200 dark:shadow-none relative overflow-hidden">
            <div class="absolute -top-10 -right-10 w-40 h-40 bg-white/10 rounded-full blur-3xl"></div>
            <h2 class="text-xl font-black mb-8 relative z-10">Derniers Logs</h2>
            <div class="space-y-6 relative z-10">
                <?php foreach(array_slice($activities, 0, 3) as $log): ?>
                <div class="flex gap-4 group">
                    <div class="w-1 h-10 bg-white/20 rounded-full group-hover:bg-white transition-all"></div>
                    <div>
                        <p class="text-xs font-bold text-indigo-200 uppercase tracking-tighter mb-1"><?php echo Helpers::e($log['full_name'] ?? 'Système'); ?></p>
                        <p class="text-sm font-black leading-tight"><?php echo Helpers::e($log['action']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="logs.php" class="mt-10 block text-center py-4 bg-white/10 hover:bg-white/20 rounded-2xl font-black text-xs uppercase tracking-[0.2em] transition-all">Voir tout l'historique</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    
    // Fake data for demonstration - in production this would come from PHP
    const labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
    const dataIn = [450, 620, 390, 810, 550, 920, 710];
    const dataOut = [300, 480, 210, 590, 430, 200, 310];

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Entrées',
                data: dataIn,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 4,
                tension: 0.4,
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 6
            }, {
                label: 'Sorties',
                data: dataOut,
                borderColor: '#ef4444',
                backgroundColor: 'rgba(239, 68, 68, 0.05)',
                borderWidth: 4,
                tension: 0.4,
                fill: true,
                pointRadius: 0,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { display: false },
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: 'Inter', weight: '800', size: 10 },
                        color: '#94a3b8'
                    }
                }
            }
        }
    });
</script>

<?php 
// End components and main content
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
