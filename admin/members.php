<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'secretaire']);

$db = Database::getInstance();
$search = $_GET['search'] ?? '';
$pageTitle = "Gestion des Membres";

// Fetch Members with search if provided
$query = "SELECT * FROM members WHERE full_name LIKE ? OR matricule LIKE ? ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute(["%$search%", "%$search%"]);
$members = $stmt->fetchAll();

// Handle Member Deletion
if (isset($_GET['delete'])) {
    $deleteId = $_GET['delete'];
    try {
        $db->prepare("DELETE FROM members WHERE id = ?")->execute([$deleteId]);
        Auth::logActivity($_SESSION['user_id'], "Suppression du membre ID: $deleteId", 'identity');
        header("Location: members.php?msg=deleted");
        exit;
    } catch (Exception $e) {
        $error = "Impossible de supprimer ce membre : il est lié à d'autres données (finances, présences, etc.).";
    }
}

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if(isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
<script>
    Swal.fire({
        icon: 'success',
        title: 'Supprimé !',
        text: 'Le membre a été retiré avec succès.',
        timer: 3000,
        showConfirmButton: false,
        background: '#fff',
        customClass: { title: 'font-black text-slate-900', popup: 'rounded-[32px]' }
    });
</script>
<?php endif; ?>

<div class="space-y-8">
    <!-- Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 bg-white dark:bg-slate-900 p-8 rounded-[32px] shadow-sm border border-slate-100 dark:border-slate-800">
        <div class="relative flex-1 max-w-md group">
            <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                <i class="fas fa-search"></i>
            </div>
            <form method="GET" action="members.php">
                <input type="text" name="search" value="<?php echo Helpers::e($search); ?>" placeholder="Rechercher par nom ou matricule..."
                    class="w-full pl-14 pr-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-semibold text-slate-800 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
            </form>
        </div>
        
        <div class="flex items-center gap-4">
            <button class="px-6 py-4 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold rounded-2xl hover:bg-slate-200 dark:hover:bg-slate-700 transition-all flex items-center gap-2">
                <i class="fas fa-filter"></i>
                Filtrer
            </button>
            <a href="member_add.php" class="px-8 py-4 bg-indigo-600 text-white font-extrabold rounded-2xl shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0 transition-all flex items-center gap-3">
                <i class="fas fa-plus"></i>
                Nouveau Membre
            </a>
        </div>
    </div>

    <!-- Members Table/Grid -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none">Membre</th>
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none">Matricule</th>
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none">Sexe</th>
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none">Statut</th>
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none">Date</th>
                        <th class="px-10 py-6 text-[11px] font-extrabold text-slate-400 uppercase tracking-widest leading-none text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php if (empty($members)): ?>
                        <tr>
                            <td colspan="6" class="px-10 py-20 text-center">
                                <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 dark:text-slate-600">
                                    <i class="fas fa-users-slash text-3xl"></i>
                                </div>
                                <p class="text-slate-400 font-bold">Aucun membre trouvé.</p>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($members as $member): ?>
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/80 transition-all group">
                        <td class="px-10 py-5">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex-shrink-0 overflow-hidden border-2 border-white dark:border-slate-700 shadow-sm ring-1 ring-slate-100 dark:ring-slate-800 group-hover:ring-indigo-100 transition-all">
                                    <?php if ($member['photo']): ?>
                                        <img src="<?php echo SITE_URL . '/' . $member['photo']; ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center text-slate-300 dark:text-slate-700">
                                            <i class="fas fa-user text-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="font-extrabold text-slate-900 dark:text-white leading-tight"><?php echo Helpers::e($member['full_name']); ?></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium mt-1"><?php echo Helpers::e($member['phone'] ?? 'Pas de téléphone'); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-10 py-5">
                            <span class="px-4 py-1.5 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400 text-xs font-extrabold rounded-lg tracking-wider">
                                <?php echo Helpers::e($member['matricule']); ?>
                            </span>
                        </td>
                        <td class="px-10 py-5">
                             <div class="flex items-center gap-2">
                                <?php if (isset($member['gender']) && $member['gender'] === 'M'): ?>
                                    <i class="fas fa-mars text-blue-500"></i>
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300">Masculin</span>
                                <?php else: ?>
                                    <i class="fas fa-venus text-pink-500"></i>
                                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300">Féminin</span>
                                <?php endif; ?>
                             </div>
                        </td>
                        <td class="px-10 py-5">
                            <?php 
                                $statusClasses = [
                                    'active' => 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400',
                                    'inactive' => 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400',
                                    'pending' => 'bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400'
                                ];
                                $statusLabels = [
                                    'active' => 'Actif',
                                    'inactive' => 'Inactif',
                                    'pending' => 'En attente'
                                ];
                                $st = $member['status'] ?? 'pending';
                            ?>
                            <span class="px-4 py-2 <?php echo $statusClasses[$st]; ?> text-[10px] font-extrabold uppercase rounded-full tracking-widest">
                                <?php echo $statusLabels[$st]; ?>
                            </span>
                        </td>
                        <td class="px-10 py-5">
                            <span class="text-sm text-slate-500 dark:text-slate-400 font-bold"><?php echo isset($member['created_at']) ? date('d M Y', strtotime($member['created_at'])) : '-'; ?></span>
                        </td>
                        <td class="px-10 py-5 text-right">
                            <div class="flex items-center justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                <a href="member_card.php?id=<?php echo $member['id']; ?>" title="Carte de Membre" class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all shadow-sm">
                                    <i class="fas fa-id-card text-sm"></i>
                                </a>
                                <a href="member_view.php?id=<?php echo $member['id']; ?>" title="Voir Profil" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all">
                                    <i class="fas fa-eye text-sm"></i>
                                </a>
                                <a href="member_edit.php?id=<?php echo $member['id']; ?>" title="Modifier" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 rounded-xl flex items-center justify-center hover:bg-amber-500 hover:text-white transition-all">
                                    <i class="fas fa-edit text-sm"></i>
                                </a>
                                <button onclick="confirmDelete(<?php echo $member['id']; ?>, '<?php echo addslashes($member['full_name']); ?>')" title="Supprimer" class="w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 rounded-xl flex items-center justify-center hover:bg-red-500 hover:text-white transition-all">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    Swal.fire({
        title: 'Êtes-vous sûr ?',
        text: `Vous allez supprimer définitivement le membre ${name}. Cette action est irréversible.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#ef4444',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler',
        background: '#fff',
        customClass: {
            title: 'font-black text-slate-900',
            popup: 'rounded-[32px]',
            confirmButton: 'rounded-2xl px-6 py-3 font-bold',
            cancelButton: 'rounded-2xl px-6 py-3 font-bold'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = `members.php?delete=${id}`;
        }
    });
}
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
