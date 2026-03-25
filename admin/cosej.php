<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'tresorier']);

$db = Database::getInstance();
$pageTitle = "Portefeuille COSE-J";

// Fetch Members for Dropdown
$members = $db->query("SELECT id, full_name, matricule FROM members WHERE status = 'active' ORDER BY full_name")->fetchAll();

// Handle Contribution Addition
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_contribution'])) {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];
    $currency_id = $_POST['currency_id'];
    $date = $_POST['contribution_date'];
    $period = $_POST['period'] ?? date('F Y'); // Moins/Année de cotisation
    $week_number = $_POST['week_number'] ?? 1; // Semaine 1, 2, 3, 4
    
    // Auto-calculate units (1 Unit = 1000 FC)
    $rate = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'currency_usd_rate'")->fetchColumn() ?: 2800;
    
    // Proof Upload
    $proofPath = null;
    if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/cosej/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $ext = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
        $fileName = 'proof_' . time() . '_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $uploadDir . $fileName)) {
            $proofPath = 'uploads/cosej/' . $fileName;
        }
    }

    $units = ($currCode === 'USD') ? ($amount * $rate / 1000) : ($amount / 1000);

    try {
        $db->beginTransaction();
        
        $stmt = $db->prepare("INSERT INTO cosej_contributions (member_id, amount, currency_id, units, contribution_date, proof_image, status, recorded_by) VALUES (?, ?, ?, ?, ?, ?, 'validated', ?)");
        $stmt->execute([$member_id, $amount, $currency_id, (int)$units, $date, $proofPath, $_SESSION['user_id']]);
        
        $description = "COSE-J : " . $period . " (Semaine " . $week_number . ")";
        $stmtF = $db->prepare("INSERT INTO transactions (type, category, amount, currency_id, description, recorded_by) VALUES ('income', 'COSE-J', ?, ?, ?, ?)");
        $stmtF->execute([$amount, $currency_id, $description, $_SESSION['user_id']]);

        $db->commit();
        $success = "Contribution COSE-J validée avec succès ! (" . (int)$units . " unités)";
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Erreur : " . $e->getMessage();
    }
}

// Stats COSE-J
$totalUnits = $db->query("SELECT SUM(units) FROM cosej_contributions WHERE status = 'validated'")->fetchColumn() ?: 0;
$totalMembersCosej = $db->query("SELECT COUNT(DISTINCT member_id) FROM cosej_contributions")->fetchColumn() ?: 0;

// Search Logic
$search = $_GET['search'] ?? '';
$where = "WHERE c.status = 'validated'";
$params = [];
if ($search) {
    $where .= " AND (m.full_name LIKE ? OR m.matricule LIKE ?)";
    $params = ["%$search%", "%$search%"];
}

// Recent COSE-J Transactions
$stmtReg = $db->prepare("
    SELECT c.*, m.full_name, m.matricule, m.photo, curr.symbol 
    FROM cosej_contributions c 
    JOIN members m ON c.member_id = m.id 
    JOIN currencies curr ON c.currency_id = curr.id 
    $where
    ORDER BY c.created_at DESC LIMIT 20
");
$stmtReg->execute($params);
$contributions = $stmtReg->fetchAll();

$currencies = $db->query("SELECT * FROM currencies")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-6 md:space-y-10">
    <!-- COSE-J Summary Card -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] md:rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="bg-gradient-to-r from-amber-500 to-orange-600 p-6 md:p-10 text-white flex flex-col md:flex-row items-center justify-between gap-8">
            <div class="flex items-center gap-4 md:gap-6">
                <div class="w-16 h-16 md:w-20 md:h-20 bg-white/20 backdrop-blur-md rounded-2xl md:rounded-3xl flex items-center justify-center text-2xl md:text-3xl">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <div>
                    <h2 class="text-2xl md:text-3xl font-black italic tracking-tighter leading-none">COSE-J Digital</h2>
                    <p class="text-amber-100 font-bold uppercase tracking-widest text-[8px] md:text-[10px] mt-2">Solidarité & Prévoyance</p>
                </div>
            </div>
            
            <div class="flex gap-8 md:gap-12">
                <div class="text-center">
                    <p class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-60">Total Unités</p>
                    <p class="text-3xl md:text-4xl font-black mt-2"><?php echo number_format($totalUnits, 0, '.', ' '); ?></p>
                </div>
                <div class="text-center">
                    <p class="text-[9px] md:text-[10px] font-black uppercase tracking-widest opacity-60">Participants</p>
                    <p class="text-3xl md:text-4xl font-black mt-2"><?php echo $totalMembersCosej; ?></p>
                </div>
            </div>
        </div>

        <div class="p-6 md:p-10 grid grid-cols-1 md:grid-cols-2 gap-8 items-center bg-slate-50/50 dark:bg-slate-800/20">
             <div class="space-y-2">
                 <h4 class="text-lg font-black text-slate-800 dark:text-white">Carnet Numérique</h4>
                 <p class="text-sm text-slate-500 dark:text-slate-400 font-medium leading-relaxed max-w-md">
                     Digitalisation complète du carnet de solidarité. Chaque unité (1000 FC) est tracée avec un QR unique.
                 </p>
             </div>
             <div class="flex md:justify-end">
                 <button onclick="document.getElementById('modal-cosej').classList.remove('hidden')" class="w-full md:w-auto px-8 py-4 md:px-10 md:py-5 bg-amber-600 text-white font-black rounded-2xl md:rounded-3xl shadow-xl shadow-amber-200 dark:shadow-none hover:bg-amber-700 transition-all flex items-center justify-center gap-3">
                     <i class="fas fa-plus-circle"></i> Enregistrer une Unité
                 </button>
             </div>
        </div>
    </div>

    <!-- History & Search -->
    <div class="bg-white dark:bg-slate-900 rounded-[32px] md:rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-6 md:p-8 border-b border-slate-50 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <h3 class="text-xl font-black text-slate-900 dark:text-white">Registre COSE-J</h3>
            <form action="cosej.php" method="GET" class="relative group w-full md:w-80">
                <i class="fas fa-search absolute left-5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-amber-500 transition-colors"></i>
                <input type="text" name="search" value="<?php echo Helpers::e($search); ?>" placeholder="Rechercher un membre..."
                    class="w-full pl-12 pr-6 py-3.5 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-amber-100 dark:focus:ring-amber-900/20 transition-all">
            </form>
        </div>
        
        <div class="overflow-x-auto">
             <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-6 md:px-8 py-5 text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none">Membre & Détails</th>
                        <th class="px-6 md:px-8 py-5 text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none hidden md:table-cell">Date</th>
                        <th class="px-6 md:px-8 py-5 text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none text-center">Unités</th>
                        <th class="px-6 md:px-8 py-5 text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none text-right">Montant</th>
                        <th class="px-6 md:px-8 py-5 text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-widest leading-none text-right">Reçu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php if (empty($contributions)): ?>
                        <tr><td colspan="5" class="py-20 text-center font-bold text-slate-400">Aucune contribution trouvée.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($contributions as $c): ?>
                    <tr class="hover:bg-amber-50/30 dark:hover:bg-amber-950/10 transition-all group">
                        <td class="px-6 md:px-8 py-5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-800 border-2 border-white dark:border-slate-700 shadow-sm flex-shrink-0">
                                    <?php if($c['photo']): ?>
                                        <img src="<?php echo SITE_URL.'/'.$c['photo']; ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-slate-300 font-black text-xs">
                                            <?php echo substr($c['full_name'], 0, 1); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <a href="cosej_view.php?id=<?php echo $c['member_id']; ?>" class="text-sm font-black text-slate-900 dark:text-white leading-tight hover:text-amber-600 transition-colors"><?php echo Helpers::e($c['full_name']); ?></a>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider mt-1"><?php echo $c['matricule']; ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 md:px-8 py-5 hidden md:table-cell">
                            <span class="text-sm font-bold text-slate-500"><?php echo date('d M Y', strtotime($c['contribution_date'])); ?></span>
                        </td>
                        <td class="px-6 md:px-8 py-5 text-center">
                            <span class="inline-flex items-center gap-2 px-3 py-1 bg-amber-600 text-white text-[10px] font-black rounded-lg">
                                <i class="fas fa-star text-[8px]"></i>
                                <?php echo $c['units']; ?> U
                            </span>
                        </td>
                        <td class="px-6 md:px-8 py-5 text-right font-black text-slate-900 dark:text-white">
                             <div class="text-sm md:text-base"><?php echo number_format($c['amount'], $c['symbol'] === '$' ? 2 : 0, '.', ' '); ?> <span class="text-[10px] opacity-40"><?php echo $c['symbol']; ?></span></div>
                        </td>
                        <td class="px-6 md:px-8 py-5 text-right">
                             <a href="generate_receipt.php?id=<?php echo $c['id']; ?>" target="_blank" class="w-10 h-10 md:w-11 md:h-11 bg-slate-50 dark:bg-slate-800 text-slate-400 dark:text-slate-500 rounded-xl flex items-center justify-center ml-auto hover:bg-slate-900 hover:text-white dark:hover:bg-amber-600 dark:hover:text-white transition-all">
                                <i class="fas fa-file-invoice text-xs"></i>
                             </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
             </table>
        </div>
    </div>
</div>

<!-- COSE-J Modal -->
<div id="modal-cosej" class="fixed inset-0 bg-slate-950/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white w-full max-w-xl rounded-[48px] shadow-2xl overflow-hidden animate-fade-in">
        <div class="p-10 border-b border-slate-50 flex items-center justify-between">
            <h2 class="text-2xl font-black text-slate-900">Alimenter un Carnet numérique</h2>
            <button onclick="document.getElementById('modal-cosej').classList.add('hidden')" class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-red-500"><i class="fas fa-times"></i></button>
        </div>

        <form action="cosej.php" method="POST" enctype="multipart/form-data" class="p-10 space-y-6">
            <div class="space-y-2">
                <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Sélectionner le Membre</label>
                <select name="member_id" required class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-amber-100 transition-all outline-none">
                    <?php foreach ($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo $m['full_name']; ?> (<?php echo $m['matricule']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Période (Mois/Année)</label>
                    <input type="text" name="period" value="<?php echo date('F Y'); ?>" placeholder="ex: Février 2026"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-amber-100 transition-all outline-none">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Semaine n°</label>
                    <select name="week_number" class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-amber-100 transition-all outline-none">
                        <option value="1">Semaine 1</option>
                        <option value="2">Semaine 2</option>
                        <option value="3">Semaine 3</option>
                        <option value="4">Semaine 4</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Montant versé</label>
                    <input type="number" name="amount" required placeholder="ex: 5000"
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-black text-xl focus:ring-4 focus:ring-amber-100 transition-all outline-none">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Devise</label>
                    <select name="currency_id" required class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold outline-none">
                        <?php foreach ($currencies as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo $c['code']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Date de contribution</label>
                    <input type="date" name="contribution_date" value="<?php echo date('Y-m-d'); ?>" 
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl font-bold focus:ring-4 focus:ring-amber-100 transition-all outline-none">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Preuve / Bordereau (Optionnel)</label>
                    <input type="file" name="proof_image" accept="image/*"
                        class="w-full px-2 py-3.5 bg-slate-50 border-2 border-slate-100 rounded-2xl text-xs font-bold file:mr-4 file:py-1 file:px-4 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-amber-600 file:text-white hover:file:bg-amber-700 cursor-pointer">
                </div>
            </div>

            <button type="submit" name="add_contribution" class="w-full py-5 bg-amber-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-amber-100 hover:bg-amber-700 transition-all">
                Enregistrer la contribution
            </button>
        </form>
    </div>
</div>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
