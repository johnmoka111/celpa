<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin']);

$db = Database::getInstance();
$success = '';
$error = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Add / Update User
    if (isset($_POST['save_user'])) {
        $uid    = $_POST['user_id'] ?? null;
        $name   = trim($_POST['full_name']);
        $email  = trim($_POST['email']);
        $role   = $_POST['role_id'];
        $status = $_POST['status'];
        $pwd    = $_POST['password'] ?? '';

        if ($uid) {
            // Update
            $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, role_id=?, status=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $status, $uid]);
            if (!empty($pwd)) {
                $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pwd, PASSWORD_BCRYPT), $uid]);
            }
            $success = "Compte agent mis à jour.";
        } else {
            // Create
            if (empty($pwd)) { $error = "Le mot de passe est requis pour créer un compte."; }
            else {
                $stmt = $db->prepare("INSERT INTO users (full_name, email, password, role_id, status) VALUES (?,?,?,?,?)");
                $stmt->execute([$name, $email, password_hash($pwd, PASSWORD_BCRYPT), $role, $status]);
                $success = "Compte agent créé avec succès.";
            }
        }
        Auth::logActivity($_SESSION['user_id'], "Gestion compte utilisateur: $name", 'core');
    }

    // Toggle Status
    if (isset($_POST['toggle_status'])) {
        $uid = $_POST['toggle_uid'];
        $db->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$uid]);
        header("Location: users.php?msg=toggled"); exit;
    }
}

// Fetch Data
$users = $db->query("
    SELECT u.*, r.name as role_name, r.slug as role_slug
    FROM users u JOIN roles r ON u.role_id = r.id
    ORDER BY r.id ASC, u.full_name ASC
")->fetchAll();
$roles = $db->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editUser = $stmt->fetch();
}

$pageTitle = "Gestion des Agents";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">Agents & Accès Système</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium mt-1">Gérez les comptes, rôles et permissions de chaque agent.</p>
        </div>
        <button onclick="document.getElementById('modal-user').classList.remove('hidden')"
            class="px-8 py-4 bg-indigo-600 text-white font-black rounded-[24px] shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 transition-all flex items-center gap-3">
            <i class="fas fa-user-plus"></i> Ajouter un Agent
        </button>
    </div>

    <!-- Feedback -->
    <?php if ($success): ?>
    <div class="p-5 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-2xl flex items-center gap-3">
        <i class="fas fa-check-circle text-xl"></i> <p class="font-bold"><?php echo $success; ?></p>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="p-5 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-2xl flex items-center gap-3">
        <i class="fas fa-times-circle text-xl"></i> <p class="font-bold"><?php echo $error; ?></p>
    </div>
    <?php endif; ?>

    <!-- Users Table -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Agent</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Email</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest">Rôle</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center">Statut</th>
                        <th class="px-8 py-6 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php foreach ($users as $u): 
                        $roleColors = [
                            'super_admin' => 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300',
                            'admin' => 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-300',
                            'secretaire' => 'bg-sky-100 dark:bg-sky-900/30 text-sky-700 dark:text-sky-300',
                            'tresorier' => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300',
                            'caissier' => 'bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-300',
                            'logistique' => 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-300',
                            'communication' => 'bg-pink-100 dark:bg-pink-900/30 text-pink-700 dark:text-pink-300',
                            'protocole' => 'bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300',
                        ];
                        $rc = $roleColors[$u['role_slug']] ?? 'bg-slate-100 text-slate-600';
                    ?>
                    <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-all">
                        <td class="px-8 py-5">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-black text-xl text-slate-400">
                                    <?php if ($u['photo']): ?>
                                        <img src="<?php echo SITE_URL.'/'.$u['photo']; ?>" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($u['full_name']); ?></p>
                                    <?php if ($u['last_login']): ?>
                                    <p class="text-[10px] text-slate-400 font-bold">Dernière connexion : <?php echo date('d/m/Y H:i', strtotime($u['last_login'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-5 text-sm font-medium text-slate-600 dark:text-slate-400"><?php echo Helpers::e($u['email']); ?></td>
                        <td class="px-8 py-5">
                            <span class="px-3 py-1.5 text-[9px] font-black uppercase tracking-widest rounded-full <?php echo $rc; ?>">
                                <?php echo Helpers::e($u['role_name']); ?>
                            </span>
                        </td>
                        <td class="px-8 py-5 text-center">
                            <form method="POST" class="inline">
                                <input type="hidden" name="toggle_uid" value="<?php echo $u['id']; ?>">
                                <button type="submit" name="toggle_status" 
                                    class="px-4 py-1.5 rounded-full text-[9px] font-black uppercase tracking-widest transition-all
                                        <?php echo $u['status'] === 'active' ? 'bg-emerald-100 text-emerald-600 hover:bg-red-50 hover:text-red-500' : 'bg-red-100 text-red-500 hover:bg-emerald-50 hover:text-emerald-600'; ?>">
                                    <?php echo $u['status'] === 'active' ? 'Actif' : 'Désactivé'; ?>
                                </button>
                            </form>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <a href="?edit=<?php echo $u['id']; ?>" 
                                onclick="openEditModal(<?php 
                                    echo htmlspecialchars(json_encode([
                                        'id' => $u['id'], 
                                        'full_name' => $u['full_name'],
                                        'email' => $u['email'],
                                        'role_id' => $u['role_id'],
                                        'status' => $u['status']
                                    ]), ENT_QUOTES); 
                                ?>); return false;"
                                class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 rounded-xl flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all inline-flex">
                                <i class="fas fa-edit text-xs"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Reference Card -->
    <div class="bg-slate-900 dark:bg-slate-800 rounded-[40px] p-10 text-white">
        <h3 class="text-sm font-black uppercase tracking-widest mb-8 text-slate-400">Récapitulatif des Accès par Rôle</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
            <?php
            $roleAccess = [
                'Super Admin' => ['super_admin', ['Tout le système, paramètres, budgets, users']],
                'Secrétaire' => ['secretaire', ['Membres, Cartes ID, Inscriptions']],
                'Trésorier' => ['tresorier', ['COSE-J, Valider réquisitions, Rapports fin.']],
                'Caissier' => ['caissier', ['Encaisser, Payer, Émettre reçus']],
                'Logistique' => ['logistique', ['Stock, Inventaire, États de besoin']],
                'Communication' => ['communication', ['Actualités, Programmes, Médias']],
                'Protocole' => ['protocole', ['Présences, Événements, Scan QR']],
                'Admin' => ['admin', ['Supervision générale, sans config critique']],
            ];
            $rc2 = [
                'super_admin' => 'from-indigo-600 to-purple-600',
                'secretaire' => 'from-sky-500 to-blue-600',
                'tresorier' => 'from-emerald-500 to-teal-600',
                'caissier' => 'from-teal-400 to-cyan-600',
                'logistique' => 'from-amber-500 to-orange-500',
                'communication' => 'from-pink-500 to-rose-500',
                'protocole' => 'from-rose-400 to-red-500',
                'admin' => 'from-slate-500 to-slate-700',
            ];
            foreach($roleAccess as $roleName => [$slug, $perms]):
            ?>
            <div class="p-5 bg-white/5 rounded-3xl border border-white/10">
                <div class="w-8 h-8 rounded-xl bg-gradient-to-br <?php echo $rc2[$slug]; ?> flex items-center justify-center text-xs font-black text-white mb-3">
                    <?php echo strtoupper(substr($roleName, 0, 1)); ?>
                </div>
                <p class="text-sm font-black mb-2"><?php echo $roleName; ?></p>
                <p class="text-[10px] text-slate-400 leading-relaxed"><?php echo implode(', ', $perms); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Add/Edit User Modal -->
<div id="modal-user" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[48px] shadow-2xl overflow-hidden relative">
        <button onclick="document.getElementById('modal-user').classList.add('hidden')" 
            class="absolute top-8 right-8 w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>
        
        <form action="users.php" method="POST" class="p-10 md:p-14 space-y-6">
            <input type="hidden" name="user_id" id="form-user-id" value="">
            <h2 class="text-3xl font-black text-slate-900 dark:text-white" id="modal-title">Nouvel Agent</h2>
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Gestion des accès système</p>

            <div class="space-y-2">
                <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Nom Complet</label>
                <input type="text" name="full_name" id="form-name" required placeholder="Ex: Jean Kasongo"
                    class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900 outline-none">
            </div>
            <div class="space-y-2">
                <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Adresse Email</label>
                <input type="email" name="email" id="form-email" required placeholder="agent@celpaj.org"
                    class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Rôle</label>
                    <select name="role_id" id="form-role" required class="w-full px-4 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none">
                        <?php foreach($roles as $r): ?>
                        <option value="<?php echo $r['id']; ?>"><?php echo Helpers::e($r['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Statut</label>
                    <select name="status" id="form-status" class="w-full px-4 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none">
                        <option value="active">Actif</option>
                        <option value="inactive">Désactivé</option>
                    </select>
                </div>
            </div>
            <div class="space-y-2">
                <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Mot de passe <span id="pwd-note" class="text-[9px] normal-case font-medium text-slate-400">(laisser vide pour ne pas changer)</span></label>
                <input type="password" name="password" id="form-password" placeholder="••••••••"
                    class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900 outline-none">
            </div>

            <button type="submit" name="save_user" class="w-full py-5 bg-indigo-600 text-white font-black text-lg rounded-2xl shadow-xl shadow-indigo-100 dark:shadow-none hover:bg-indigo-700 transition-all mt-4">
                <i class="fas fa-save mr-2"></i> Enregistrer
            </button>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('modal-title').textContent = 'Modifier l\'Agent';
    document.getElementById('form-user-id').value = data.id;
    document.getElementById('form-name').value = data.full_name;
    document.getElementById('form-email').value = data.email;
    document.getElementById('form-role').value = data.role_id;
    document.getElementById('form-status').value = data.status;
    document.getElementById('pwd-note').textContent = '(laisser vide pour ne pas changer)';
    document.getElementById('modal-user').classList.remove('hidden');
}
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
