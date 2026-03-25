<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'tresorier', 'caissier']);

$db = Database::getInstance();
$pageTitle = "Gestion Financière";

// Fetch Exchange Rate
$exchangeRate = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'currency_usd_rate'")->fetchColumn() ?: 2800;

// Handle Transaction Addition
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $type = $_POST['type'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $currency_id = $_POST['currency_id'];
    $description = $_POST['description'];
    
    try {
        $stmt = $db->prepare("INSERT INTO transactions (type, category, amount, currency_id, description, source_module, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$type, $category, $amount, $currency_id, $description, $_POST['source_module'] ?? 'manual_entry', $_SESSION['user_id']]);
        
        Auth::logActivity($_SESSION['user_id'], "Enregistrement $type: $amount", 'finance');
        
        $_SESSION['success_msg'] = "Transaction enregistrée avec succès !";
        header("Location: finance.php");
        exit;
    } catch (Exception $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Get message from session
if (isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

// Fetch Totals (Calculating correctly Income - Expense)
$totalCDFIn = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'CDF') AND type = 'income'")->fetchColumn() ?: 0;
$totalCDFOut = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'CDF') AND type = 'expense'")->fetchColumn() ?: 0;
$totalCDF = $totalCDFIn - $totalCDFOut;

$totalUSDIn = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'USD') AND type = 'income'")->fetchColumn() ?: 0;
$totalUSDOut = $db->query("SELECT SUM(amount) FROM transactions WHERE currency_id = (SELECT id FROM currencies WHERE code = 'USD') AND type = 'expense'")->fetchColumn() ?: 0;
$totalUSD = $totalUSDIn - $totalUSDOut;

// Global Balance in CDF (Converted)
$globalBalanceCDF = $totalCDF + ($totalUSD * $exchangeRate);

// Fetch Recent Transactions
$transactions = $db->query("
    SELECT t.*, c.code as currency_code, c.symbol as currency_symbol, u.full_name as recorder 
    FROM transactions t 
    JOIN currencies c ON t.currency_id = c.id 
    JOIN users u ON t.recorded_by = u.id 
    ORDER BY t.created_at DESC LIMIT 10
")->fetchAll();

$currencies = $db->query("SELECT * FROM currencies")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
        <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 relative overflow-hidden group">
            <div class="relative">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Solde Combiné (FC)</p>
                <h3 class="text-3xl font-black mt-2 text-slate-900 dark:text-white"><?php echo number_format($globalBalanceCDF, 0, '.', ' '); ?> <span class="text-sm font-bold opacity-40">FC</span></h3>
                <p class="text-[10px] text-slate-400 mt-2 font-bold italic">Converti au taux du jour</p>
            </div>
        </div>

        <div class="bg-gradient-to-br from-emerald-600 to-teal-700 p-8 rounded-[40px] shadow-xl shadow-emerald-200 text-white relative overflow-hidden group">
            <div class="absolute top-0 right-0 p-8 opacity-10 group-hover:scale-110 transition-transform">
                <i class="fas fa-wallet text-6xl"></i>
            </div>
            <div class="relative">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] opacity-80">Caisse CDF</p>
                <h3 class="text-3xl font-black mt-2"><?php echo number_format($totalCDF, 0, '.', ' '); ?> <span class="text-sm font-bold">FC</span></h3>
            </div>
        </div>

        <div class="bg-gradient-to-br from-indigo-600 to-blue-700 p-8 rounded-[40px] shadow-xl shadow-indigo-200 text-white relative overflow-hidden group">
            <div class="absolute top-0 right-0 p-8 opacity-10 group-hover:scale-110 transition-transform">
                <i class="fas fa-dollar-sign text-6xl"></i>
            </div>
            <div class="relative">
                <p class="text-[10px] font-black uppercase tracking-[0.2em] opacity-80">Caisse USD</p>
                <h3 class="text-3xl font-black mt-2"><?php echo number_format($totalUSD, 2); ?> <span class="text-sm font-bold">$</span></h3>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col justify-center items-center text-center">
             <button onclick="document.getElementById('modal-transaction').classList.remove('hidden')" class="w-full py-4 bg-slate-900 dark:bg-slate-800 text-white font-black rounded-2xl hover:bg-black dark:hover:bg-indigo-600 transition-all flex items-center justify-center gap-2">
                 <i class="fas fa-plus text-xs"></i> Opération
             </button>
        </div>
    </div>

    <!-- Main Content Table -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="text-xl font-black text-slate-900 dark:text-white">Flux de Trésorerie</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400 font-medium">Historique des 10 dernières opérations financières.</p>
            </div>
            <div class="flex gap-3">
                 <a href="finance_report.php" target="_blank" class="px-6 py-3 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition-all flex items-center gap-2">
                    <i class="fas fa-download"></i> Rapport PDF
                 </a>
                 <button class="px-6 py-3 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 font-bold rounded-xl hover:bg-indigo-100 transition-all flex items-center gap-2">
                    <i class="fas fa-filter"></i> Filtrer
                 </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none">Date</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none">Catégorie / Détails</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none">Source</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none">Encaissé par</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none text-right">Montant</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php foreach ($transactions as $t): ?>
                    <tr class="group hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-all">
                        <td class="px-8 py-5">
                            <div class="flex flex-col">
                                <span class="text-sm font-black text-slate-900 dark:text-white"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span>
                                <span class="text-[10px] text-slate-400 font-bold mt-1 uppercase"><?php echo date('H:i', strtotime($t['created_at'])); ?></span>
                            </div>
                        </td>
                        <td class="px-8 py-5">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center <?php echo $t['type'] === 'income' ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600' : 'bg-red-50 dark:bg-red-900/20 text-red-600'; ?>">
                                    <i class="fas <?php echo $t['type'] === 'income' ? 'fa-arrow-down' : 'fa-arrow-up'; ?> text-xs"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-black text-slate-800 dark:text-slate-200"><?php echo Helpers::e($t['category']); ?></p>
                                    <p class="text-xs text-slate-400 font-medium max-w-[200px] truncate"><?php echo Helpers::e($t['description']); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-5">
                            <span class="font-bold text-slate-600 dark:text-slate-400"><?php echo Helpers::e($t['recorder']); ?></span>
                        </td>
                        <td class="px-8 py-5">
                            <?php
                            $srcMap = [
                                'manual_entry'   => ['bg-slate-100 text-slate-500', 'fa-pencil-alt', 'Manuel'],
                                'cosej'          => ['bg-amber-100 text-amber-700', 'fa-coins', 'COSE-J'],
                                'online_payment' => ['bg-emerald-100 text-emerald-700', 'fa-mobile-alt', 'M-Money'],
                                'choir'          => ['bg-pink-100 text-pink-700', 'fa-music', 'Chorale'],
                            ];
                            $src = $t['source_module'] ?? 'manual_entry';
                            [$sc, $si, $sl] = $srcMap[$src] ?? $srcMap['manual_entry'];
                            ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[9px] font-black uppercase tracking-wider <?php echo $sc; ?>">
                                <i class="fas <?php echo $si; ?>"></i> <?php echo $sl; ?>
                            </span>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <p class="text-lg font-black <?php echo $t['type'] === 'income' ? 'text-emerald-600' : 'text-red-500'; ?>">
                                <?php echo $t['type'] === 'income' ? '+' : '-'; ?>
                                <?php echo number_format($t['amount'], $t['currency_code'] === 'USD' ? 2 : 0, '.', ' '); ?>
                                <span class="text-xs uppercase ml-1 opacity-60"><?php echo $t['currency_symbol']; ?></span>
                            </p>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <button class="w-10 h-10 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-lg flex items-center justify-center ml-auto hover:bg-slate-900 hover:text-white dark:hover:bg-indigo-600 transition-all">
                                <i class="fas fa-print text-xs"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Transaction Modal -->
<div id="modal-transaction" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white w-full max-w-2xl rounded-[48px] shadow-2xl overflow-hidden animate-fade-in relative">
        <button onclick="document.getElementById('modal-transaction').classList.add('hidden')" class="absolute top-8 right-8 w-12 h-12 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>

        <form action="finance.php" method="POST" class="p-10 md:p-14">
            <h2 class="text-3xl font-black text-slate-900 mb-2">Nouvelle Opération</h2>
            <p class="text-slate-500 font-medium mb-12">Remplissez les informations pour le registre financier.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="space-y-4">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Type de Flux</label>
                    <div class="flex gap-4">
                        <label class="flex-1 cursor-pointer group">
                            <input type="radio" name="type" value="income" class="hidden peer" checked>
                            <div class="p-4 bg-slate-50 rounded-2xl border-2 border-transparent peer-checked:border-emerald-500 peer-checked:bg-emerald-50 text-center font-bold text-slate-600 peer-checked:text-emerald-700 transition-all">
                                <i class="fas fa-arrow-down mb-2 block text-xl"></i> Revenu
                            </div>
                        </label>
                        <label class="flex-1 cursor-pointer group">
                            <input type="radio" name="type" value="expense" class="hidden peer">
                            <div class="p-4 bg-slate-50 rounded-2xl border-2 border-transparent peer-checked:border-red-500 peer-checked:bg-red-50 text-center font-bold text-slate-600 peer-checked:text-red-700 transition-all">
                                <i class="fas fa-arrow-up mb-2 block text-xl"></i> Dépense
                            </div>
                        </label>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Catégorie</label>
                    <select name="category" required class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        <option value="Cotisation">Cotisation</option>
                        <option value="Projet">Projet / Don</option>
                        <option value="Offrande">Offrande active</option>
                        <option value="Social">Aide Sociale</option>
                        <option value="Matériel">Achat Matériel</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Montant</label>
                    <input type="number" name="amount" step="0.01" required placeholder="0.00"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-black text-2xl focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Devise</label>
                    <select name="currency_id" required class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        <?php foreach ($currencies as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo $c['code']; ?> (<?php echo $c['symbol']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="md:col-span-2 space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Libellé / Description</label>
                    <textarea name="description" rows="2" placeholder="Précisez la nature de l'opération..."
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none"></textarea>
                </div>

                <!-- SOURCE MODULE -->
                <div class="md:col-span-2 space-y-3">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Source / Origine des fonds</label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <?php
                        $sources = [
                            'manual_entry'   => ['fa-pencil-alt', 'Saisie manuelle', 'slate'],
                            'cosej'          => ['fa-coins',       'COSE-J / Épargne', 'amber'],
                            'online_payment' => ['fa-mobile-alt',  'Mobile Money',     'emerald'],
                            'choir'          => ['fa-music',       'Chorale',           'pink'],
                        ];
                        foreach($sources as $val => [$icon, $label, $color]):
                        ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="source_module" value="<?php echo $val; ?>" class="hidden peer" <?php echo $val==='manual_entry'?'checked':''; ?>>
                            <div class="p-4 bg-slate-50 rounded-2xl border-2 border-transparent peer-checked:border-<?php echo $color; ?>-400 peer-checked:bg-<?php echo $color; ?>-50 text-center font-bold text-slate-500 peer-checked:text-<?php echo $color; ?>-700 transition-all text-xs">
                                <i class="fas <?php echo $icon; ?> block text-xl mb-2"></i>
                                <?php echo $label; ?>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <button type="submit" name="add_transaction" class="w-full mt-10 py-5 bg-indigo-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all">
                Confirmer l'opération
            </button>
        </form>
    </div>
</div>

<style>
@keyframes fade-in {
    from { opacity: 0; transform: scale(0.95) translateY(20px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
.animate-fade-in {
    animation: fade-in 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
</style>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
