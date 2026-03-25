<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'logistique', 'tresorier', 'caissier']);

$db = Database::getInstance();
$pageTitle = "États de Besoin (Réquisitions)";

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role_slug'];

// Handle Status Update
if (isset($_POST['update_status']) && Auth::hasRole(['super_admin', 'tresorier', 'caissier'])) {
    $reqId = $_POST['requisition_id'];
    $newStatus = $_POST['status'];
    
    if ($newStatus === 'approved_treasury') {
        $stmt = $db->prepare("UPDATE requisitions SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $user_id, $reqId]);
    } elseif ($newStatus === 'paid') {
        $stmt = $db->prepare("UPDATE requisitions SET status = ?, paid_by = ?, paid_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $user_id, $reqId]);
    } else {
        $stmt = $db->prepare("UPDATE requisitions SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $reqId]);
    }
    
    // Log Activity
    Auth::logActivity($user_id, "Mise à jour statut réquisition #$reqId en $newStatus", 'logistics');
    
    header("Location: requisitions.php?msg=updated");
    exit;
}

// Handle New Requisition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_requisition'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $amount = $_POST['estimated_cost'];
    $currency_id = $_POST['currency_id'];
    
    $stmt = $db->prepare("INSERT INTO requisitions (requester_id, title, description, estimated_cost, currency_id, status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$user_id, $title, $description, $amount, $currency_id]);
    
    Auth::logActivity($user_id, "Nouvelle demande de besoin : $title", 'logistics');
    header("Location: requisitions.php?msg=added");
    exit;
}

// Fetch Requisitions
$query = "
    SELECT r.*, u.full_name as requester, c.symbol, c.code as currency_code
    FROM requisitions r
    JOIN users u ON r.requester_id = u.id
    JOIN currencies c ON r.currency_id = c.id
    ORDER BY r.created_at DESC
";
$requisitions = $db->query($query)->fetchAll();
$currencies = $db->query("SELECT * FROM currencies")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">États de Besoin</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium mt-1">Gérez les demandes d'achat et décaissements logistiques.</p>
        </div>
        
        <?php if ($user_role === 'logistique' || $user_role === 'super_admin'): ?>
        <button onclick="document.getElementById('modal-requisition').classList.remove('hidden')" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-[24px] shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center gap-3">
            <i class="fas fa-plus-circle"></i> Créer une Demande
        </button>
        <?php endif; ?>
    </div>

    <!-- Stats for Workflow -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <?php 
        $counts = [
            'pending' => 0,
            'approved_treasury' => 0,
            'paid' => 0,
            'rejected' => 0
        ];
        foreach($requisitions as $r) {
            if(isset($counts[$r['status']])) $counts[$r['status']]++;
        }
        ?>
        <div class="p-6 bg-white dark:bg-slate-900 rounded-[32px] border border-slate-100 dark:border-slate-800">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">En attente</p>
            <p class="text-3xl font-black text-slate-900 dark:text-white"><?php echo $counts['pending']; ?></p>
        </div>
        <div class="p-6 bg-indigo-50 dark:bg-indigo-900/10 rounded-[32px] border border-indigo-100 dark:border-indigo-900/30">
            <p class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-1">Approuvées</p>
            <p class="text-3xl font-black text-indigo-600 dark:text-indigo-400"><?php echo $counts['approved_treasury']; ?></p>
        </div>
        <div class="p-6 bg-emerald-50 dark:bg-emerald-900/10 rounded-[32px] border border-emerald-100 dark:border-emerald-900/30">
            <p class="text-[10px] font-black text-emerald-400 uppercase tracking-widest mb-1">Décaissées (Payées)</p>
            <p class="text-3xl font-black text-emerald-600 dark:text-emerald-400"><?php echo $counts['paid']; ?></p>
        </div>
        <div class="p-6 bg-red-50 dark:bg-red-900/10 rounded-[32px] border border-red-100 dark:border-red-900/30">
            <p class="text-[10px] font-black text-red-400 uppercase tracking-widest mb-1">Rejetées</p>
            <p class="text-3xl font-black text-red-600 dark:text-red-400"><?php echo $counts['rejected']; ?></p>
        </div>
    </div>

    <!-- Requisitions List -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Détails de la demande</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Demandeur</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Montant Estimé</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Statut</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php foreach ($requisitions as $r): 
                        $statusMeta = [
                            'pending' => ['label' => 'En attente', 'class' => 'bg-amber-100 text-amber-600'],
                            'approved_logistics' => ['label' => 'Validé Log', 'class' => 'bg-blue-100 text-blue-600'],
                            'approved_treasury' => ['label' => 'Validé Trésor', 'class' => 'bg-indigo-100 text-indigo-600'],
                            'paid' => ['label' => 'Payé / Terminé', 'class' => 'bg-emerald-100 text-emerald-600'],
                            'delivered' => ['label' => 'Livré', 'class' => 'bg-purple-100 text-purple-600'],
                            'rejected' => ['label' => 'Rejeté', 'class' => 'bg-red-100 text-red-600']
                        ];
                        $st = $statusMeta[$r['status']] ?? ['label' => $r['status'], 'class' => 'bg-slate-100 text-slate-600'];
                    ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all group">
                        <td class="px-8 py-6">
                            <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($r['title']); ?></p>
                            <p class="text-xs text-slate-400 font-medium mt-1 line-clamp-1"><?php echo Helpers::e($r['description']); ?></p>
                        </td>
                        <td class="px-8 py-6 text-sm font-bold text-slate-600 dark:text-slate-400"><?php echo Helpers::e($r['requester']); ?></td>
                        <td class="px-8 py-6">
                             <span class="text-lg font-black text-slate-900 dark:text-white"><?php echo number_format($r['estimated_cost'], $r['currency_code'] === 'USD' ? 2 : 0, '.', ' '); ?></span>
                             <span class="text-[10px] font-black text-slate-400 uppercase"><?php echo $r['currency_code']; ?></span>
                        </td>
                        <td class="px-8 py-6">
                            <span class="px-4 py-2 <?php echo $st['class']; ?> text-[9px] font-black uppercase rounded-full tracking-widest">
                                <?php echo $st['label']; ?>
                            </span>
                        </td>
                        <td class="px-8 py-6 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <?php if ($user_role === 'tresorier' && $r['status'] === 'pending'): ?>
                                    <form action="requisitions.php" method="POST" class="inline">
                                        <input type="hidden" name="requisition_id" value="<?php echo $r['id']; ?>">
                                        <input type="hidden" name="status" value="approved_treasury">
                                        <button type="submit" name="update_status" class="w-10 h-10 bg-indigo-600 text-white rounded-xl flex items-center justify-center hover:scale-110 transition-all"><i class="fas fa-check"></i></button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($user_role === 'caissier' && $r['status'] === 'approved_treasury'): ?>
                                    <form action="requisitions.php" method="POST" class="inline">
                                        <input type="hidden" name="requisition_id" value="<?php echo $r['id']; ?>">
                                        <input type="hidden" name="status" value="paid">
                                        <button type="submit" name="update_status" class="w-10 h-10 bg-emerald-600 text-white rounded-xl flex items-center justify-center hover:scale-110 transition-all"><i class="fas fa-hand-holding-usd"></i></button>
                                    </form>
                                <?php endif; ?>

                                <a href="requisition_print.php?id=<?php echo $r['id']; ?>" target="_blank" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-xl flex items-center justify-center hover:bg-slate-900 hover:text-white transition-all"><i class="fas fa-print text-xs"></i></a>
                                <button class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-xl flex items-center justify-center hover:bg-slate-900 hover:text-white transition-all"><i class="fas fa-eye"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- New Requisition Modal -->
<div id="modal-requisition" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white dark:bg-slate-900 w-full max-w-xl rounded-[48px] shadow-2xl overflow-hidden animate-fade-in relative">
        <button onclick="document.getElementById('modal-requisition').classList.add('hidden')" class="absolute top-8 right-8 w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>

        <form action="requisitions.php" method="POST" class="p-10 md:p-14">
            <h2 class="text-3xl font-black text-slate-900 dark:text-white mb-2">Nouvel État de Besoin</h2>
            <p class="text-slate-400 font-bold uppercase tracking-widest text-xs mb-10">Création d'une demande logistique</p>

            <div class="space-y-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Titre du besoin</label>
                    <input type="text" name="title" required placeholder="Ex: Réparation sono cénacle"
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Description détaillée</label>
                    <textarea name="description" rows="3" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Montant Estimé</label>
                        <input type="number" name="estimated_cost" required placeholder="0.00"
                            class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-black text-xl text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Devise</label>
                        <select name="currency_id" required class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                            <?php foreach ($currencies as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c['code']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <button type="submit" name="add_requisition" class="w-full mt-10 py-5 bg-indigo-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all">
                Soumettre la demande
            </button>
        </form>
    </div>
</div>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
