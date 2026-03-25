<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'logistique', 'admin']);

$db = Database::getInstance();
$pageTitle = "Gestion de la Logistique";

$success = '';
$error = '';

// Handle Item Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $item_name = trim($_POST['item_name']);
    $category = $_POST['category'];
    $quantity = (int)$_POST['quantity'];
    $unit = $_POST['unit'];

    try {
        $stmt = $db->prepare("INSERT INTO inventory (item_name, category, quantity, unit) VALUES (?, ?, ?, ?)");
        $stmt->execute([$item_name, $category, $quantity, $unit]);
        
        Auth::logActivity($_SESSION['user_id'], "Ajout inventaire : $item_name ($quantity $unit)", 'logistics');
        
        $_SESSION['success_msg'] = "Article ajouté à l'inventaire !";
        header("Location: inventory.php");
        exit;
    } catch (Exception $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Handle Stock Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    $id = $_POST['item_id'];
    $adjustment = (int)$_POST['adjustment'];
    $type = $_POST['adjustment_type'] ?? 'quantity'; // quantity, damaged, lost

    $column = 'quantity';
    if ($type === 'damaged') $column = 'damaged_qty';
    elseif ($type === 'lost') $column = 'lost_qty';
    
    try {
        if ($type !== 'quantity' && $adjustment > 0) {
            // If reporting damaged/lost, we decrease from total quantity
            $db->prepare("UPDATE inventory SET $column = $column + ?, quantity = quantity - ? WHERE id = ?")->execute([$adjustment, $adjustment, $id]);
        } else {
            $db->prepare("UPDATE inventory SET $column = $column + ? WHERE id = ?")->execute([$adjustment, $id]);
        }
        $_SESSION['success_msg'] = "Inventaire mis à jour !";
        header("Location: inventory.php");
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

// Fetch Inventory Items
$items = $db->query("SELECT * FROM inventory ORDER BY item_name ASC")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Feedback Messages -->
    <?php if ($success): ?>
        <div class="p-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-2xl flex items-center shadow-sm">
            <i class="fas fa-check-circle text-2xl mr-4"></i>
            <p class="font-extrabold text-lg"><?php echo $success; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="p-6 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-2xl flex items-center shadow-sm">
            <i class="fas fa-exclamation-circle text-2xl mr-4"></i>
            <p class="font-extrabold text-lg"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-2">
        <div>
            <h1 class="text-3xl font-black text-slate-900 dark:text-white">Inventaire & Matériel</h1>
            <p class="text-slate-500 dark:text-slate-400 font-bold mt-1">Suivi du patrimoine et des ressources de la jeunesse.</p>
        </div>
        <div class="flex gap-4">
            <a href="inventory_report.php" target="_blank" class="px-8 py-4 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-black rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm hover:bg-slate-50 transition-all flex items-center gap-3">
                <i class="fas fa-file-pdf text-red-500"></i> Rapport PDF
            </a>
            <button onclick="document.getElementById('modal-add-item').classList.remove('hidden')" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all flex items-center gap-3">
                <i class="fas fa-plus"></i> Nouvel Article
            </button>
        </div>
    </div>

    <!-- Inventory Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php foreach ($items as $item): 
            $statusColor = 'slate';
            if ($item['quantity'] <= 0) $statusColor = 'red';
            elseif ($item['quantity'] < 5) $statusColor = 'amber';
            else $statusColor = 'emerald';
        ?>
        <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 relative group transition-all hover:shadow-xl hover:shadow-indigo-500/5">
            <div class="flex justify-between items-start mb-6">
                <div class="w-14 h-14 bg-slate-50 dark:bg-slate-800 rounded-2xl flex items-center justify-center text-slate-400 dark:text-slate-500 text-2xl group-hover:bg-indigo-600 group-hover:text-white transition-all">
                    <i class="fas <?php echo ($item['category'] == 'Electronique') ? 'fa-laptop' : 'fa-box-open'; ?>"></i>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 bg-<?php echo $statusColor; ?>-50 dark:bg-<?php echo $statusColor; ?>-900/20 text-<?php echo $statusColor; ?>-600 dark:text-<?php echo $statusColor; ?>-400 text-[10px] font-black uppercase tracking-widest rounded-full">
                        <?php echo $item['quantity'] <= 0 ? 'Rupture' : ($item['quantity'] < 5 ? 'Faible' : 'En Stock'); ?>
                    </span>
                </div>
            </div>
            
            <h3 class="text-xl font-black text-slate-900 dark:text-white"><?php echo Helpers::e($item['item_name']); ?></h3>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1"><?php echo Helpers::e($item['category']); ?></p>
            
            <div class="mt-6 grid grid-cols-2 gap-4">
                <div class="p-4 bg-red-50 dark:bg-red-900/10 rounded-2xl border border-red-100 dark:border-red-900/20">
                    <p class="text-[9px] font-black text-red-500 uppercase tracking-widest mb-1">Cassés</p>
                    <p class="text-lg font-black text-red-700 dark:text-red-400"><?php echo $item['damaged_qty']; ?></p>
                </div>
                <div class="p-4 bg-orange-50 dark:bg-orange-900/10 rounded-2xl border border-orange-100 dark:border-orange-900/20">
                    <p class="text-[9px] font-black text-orange-500 uppercase tracking-widest mb-1">Perdus</p>
                    <p class="text-lg font-black text-orange-700 dark:text-orange-400"><?php echo $item['lost_qty']; ?></p>
                </div>
            </div>

            <div class="mt-8 pt-8 border-t border-slate-50 dark:border-slate-800 flex items-end justify-between">
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] leading-none mb-2">En Bon État</p>
                    <p class="text-3xl font-black text-slate-900 dark:text-white"><?php echo $item['quantity']; ?> <span class="text-xs opacity-40"><?php echo Helpers::e($item['unit']); ?></span></p>
                </div>
                <div class="flex gap-2">
                    <button onclick="openIssueModal(<?php echo $item['id']; ?>, '<?php echo addslashes($item['item_name']); ?>')" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-500 rounded-xl flex items-center justify-center hover:bg-slate-900 hover:text-white transition-all" title="Signaler un problème">
                        <i class="fas fa-exclamation-triangle text-xs"></i>
                    </button>
                    <form action="inventory.php" method="POST" class="flex gap-2">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <input type="hidden" name="adjustment" value="1">
                        <button type="submit" name="adjust_stock" value="1" class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all">
                            <i class="fas fa-plus text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Add Item Modal -->
<div id="modal-add-item" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[48px] shadow-2xl overflow-hidden animate-fade-in relative">
        <button onclick="document.getElementById('modal-add-item').classList.add('hidden')" class="absolute top-8 right-8 w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 dark:hover:bg-red-900/40 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>

        <form action="inventory.php" method="POST" class="p-10 md:p-14">
            <h2 class="text-3xl font-black text-slate-900 dark:text-white mb-2">Nouvel Article</h2>
            <p class="text-slate-500 dark:text-slate-400 font-medium mb-10">Enregistrez un nouveau matériel dans le stock.</p>

            <div class="space-y-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Nom de l'article</label>
                    <input type="text" name="item_name" required placeholder="ex: Chaises, Micro..." 
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Catégorie</label>
                        <select name="category" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                            <option value="Mobilier">Mobilier</option>
                            <option value="Electronique">Electronique</option>
                            <option value="Papeterie">Papeterie</option>
                            <option value="Ustensiles">Ustensiles</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Unité</label>
                        <select name="unit" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                            <option value="pcs">Pièces (pcs)</option>
                            <option value="lots">Lots (lots)</option>
                            <option value="kg">Kilogrammes (kg)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Quantité Initiale</label>
                    <input type="number" name="quantity" required value="0"
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-black text-2xl text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                </div>
            </div>

            <button type="submit" name="add_item" class="w-full mt-10 py-5 bg-indigo-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all">
                Ajouter au stock
            </button>
        </form>
    </div>
</div>

<!-- Issue Modal -->
<div id="modal-issue" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[48px] shadow-2xl overflow-hidden animate-fade-in relative">
        <button onclick="document.getElementById('modal-issue').classList.add('hidden')" class="absolute top-8 right-8 w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 dark:hover:bg-red-900/40 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>

        <form action="inventory.php" method="POST" class="p-10 md:p-14">
            <input type="hidden" name="item_id" id="issue-item-id">
            <h2 class="text-3xl font-black text-slate-900 dark:text-white mb-2">Signaler un Problème</h2>
            <p id="issue-item-name" class="text-indigo-600 font-black uppercase tracking-widest text-sm mb-10">Article</p>

            <div class="space-y-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Type de problème</label>
                    <select name="adjustment_type" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        <option value="damaged">Matériel Cassé / Abîmé</option>
                        <option value="lost">Matériel Perdu / Manquant</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Quantité concernée</label>
                    <input type="number" name="adjustment" required value="1" min="1"
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-black text-2xl text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                </div>
            </div>

            <button type="submit" name="adjust_stock" class="w-full mt-10 py-5 bg-red-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-red-100 hover:bg-red-700 transition-all">
                Enregistrer le problème
            </button>
        </form>
    </div>
</div>

<script>
function openIssueModal(id, name) {
    document.getElementById('issue-item-id').value = id;
    document.getElementById('issue-item-name').innerText = name;
    document.getElementById('modal-issue').classList.remove('hidden');
}
</script>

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
