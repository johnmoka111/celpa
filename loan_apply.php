<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$pageTitle = "Demande de Prêt COSE-J — " . SITE_NAME;

$success = '';
$error   = '';

// ── Handle Form Submission ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id   = (int)$_POST['member_id'];
    $amount      = (float)$_POST['amount'];
    $currency_id = (int)$_POST['currency_id'];
    $domain      = trim($_POST['project_domain'] ?? '');
    $description = trim($_POST['project_description'] ?? '');

    // Validate member exists
    $mcheck = $db->prepare("SELECT id, full_name FROM members WHERE id = ? AND status = 'active'");
    $mcheck->execute([$member_id]);
    $member = $mcheck->fetch();

    if (!$member)         { $error = "Membre introuvable ou inactif."; }
    elseif ($amount <= 0) { $error = "Le montant doit être supérieur à 0."; }
    elseif (empty($domain)) { $error = "Le domaine du projet est requis."; }
    else {
        // Upload document
        $docPath = null;
        if (isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK) {
            $allowedExt = ['pdf','doc','docx','jpg','jpeg','png'];
            $ext = strtolower(pathinfo($_FILES['document']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt)) {
                $error = "Format non autorisé. Utilisez : PDF, DOC, DOCX, JPG, PNG.";
            } elseif ($_FILES['document']['size'] > 5 * 1024 * 1024) {
                $error = "Fichier trop lourd (max 5 Mo).";
            } else {
                $uploadDir = __DIR__ . '/uploads/loan_docs/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $fname   = 'loan_' . time() . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($_FILES['document']['tmp_name'], $uploadDir . $fname)) {
                    $docPath = 'uploads/loan_docs/' . $fname;
                } else {
                    $error = "Erreur lors de l'upload du document.";
                }
            }
        }

        if (!$error) {
            $db->prepare("INSERT INTO loan_requests (user_id, amount_requested, currency_id, project_domain, project_description, document_path, analysis_status, created_at) VALUES (?,?,?,?,?,?,'pending',NOW())")
               ->execute([$member_id, $amount, $currency_id, $domain, $description, $docPath]);

            // Notify secrétaire by email (simple)
            $secretaires = $db->query("SELECT u.email FROM users u JOIN roles r ON u.role_id = r.id WHERE r.slug IN ('secretaire','super_admin') LIMIT 3")->fetchAll();
            foreach ($secretaires as $sec) {
                @mail($sec['email'], "Nouvelle demande de prêt COSE-J",
                    "Bonjour,\n\nUne nouvelle demande de prêt a été soumise par {$member['full_name']}.\nMontant : {$amount}\nDomaine : {$domain}\n\nConnectez-vous pour traiter ce dossier.\n— CELPA-J Digital Hub",
                    "From: noreply@celpa-j.org");
            }

            $success = "Votre demande a été soumise avec succès ! Vous recevrez un email dès qu'elle sera traitée.";
        }
    }
}

$members    = $db->query("SELECT id, full_name, matricule FROM members WHERE status='active' ORDER BY full_name")->fetchAll();
$currencies = $db->query("SELECT * FROM currencies")->fetchAll();

include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="min-h-screen bg-slate-50 dark:bg-slate-950 py-16">
    <div class="container mx-auto px-4 sm:px-6">
        <div class="max-w-2xl mx-auto">

            <!-- Header -->
            <div class="text-center mb-12">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-amber-500 rounded-[32px] text-white text-3xl shadow-xl shadow-amber-200 mb-6">
                    <i class="fas fa-coins"></i>
                </div>
                <h1 class="text-4xl font-black text-slate-900 dark:text-white tracking-tight">Demande de Prêt</h1>
                <p class="text-slate-500 dark:text-slate-400 mt-3 font-medium">Caisse de Solidarité (COSE-J)</p>
                <div class="mt-6 flex items-center justify-center gap-6 text-sm font-bold text-slate-400">
                    <span class="flex items-center gap-2"><i class="fas fa-circle text-amber-500 text-xs"></i> Soumission</span>
                    <span class="text-slate-200 dark:text-slate-700">→</span>
                    <span class="flex items-center gap-2"><i class="fas fa-circle text-blue-400 text-xs"></i> Analyse (Secrétaire)</span>
                    <span class="text-slate-200 dark:text-slate-700">→</span>
                    <span class="flex items-center gap-2"><i class="fas fa-circle text-indigo-500 text-xs"></i> Trésorier</span>
                    <span class="text-slate-200 dark:text-slate-700">→</span>
                    <span class="flex items-center gap-2"><i class="fas fa-circle text-emerald-500 text-xs"></i> Admin</span>
                </div>
            </div>

            <!-- Alert -->
            <?php if ($success): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-8 py-5 rounded-2xl flex items-center gap-4 font-bold mb-8">
                <i class="fas fa-check-circle text-2xl text-emerald-500"></i>
                <div>
                    <p class="font-black">Demande enregistrée !</p>
                    <p class="text-sm font-medium opacity-80"><?php echo Helpers::e($success); ?></p>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-8 py-5 rounded-2xl flex items-center gap-4 font-bold mb-8">
                <i class="fas fa-exclamation-triangle text-xl"></i> <?php echo Helpers::e($error); ?>
            </div>
            <?php endif; ?>

            <?php if (!$success): ?>
            <!-- Form -->
            <form method="POST" enctype="multipart/form-data" class="bg-white dark:bg-slate-900 rounded-[40px] shadow-xl border border-slate-100 dark:border-slate-800 p-8 sm:p-12 space-y-8">

                <!-- Member -->
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Votre nom (Membre actif)</label>
                    <select name="member_id" required class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none focus:ring-4 focus:ring-amber-100 transition-all">
                        <option value="">— Sélectionner votre profil —</option>
                        <?php foreach($members as $m): ?>
                        <option value="<?php echo $m['id']; ?>"><?php echo Helpers::e($m['full_name']); ?> (<?php echo $m['matricule']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Amount + Currency -->
                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Montant demandé</label>
                        <input type="number" name="amount" step="0.01" min="1" required placeholder="0.00"
                            class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-black text-2xl text-slate-900 dark:text-white outline-none focus:ring-4 focus:ring-amber-100 transition-all">
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Devise</label>
                        <select name="currency_id" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none focus:ring-4 focus:ring-amber-100">
                            <?php foreach($currencies as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo $c['code']; ?> (<?php echo $c['symbol']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Domain -->
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Domaine du projet</label>
                    <input type="text" name="project_domain" required placeholder="Ex: Couture, Agriculture, Commerce, Études..."
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none focus:ring-4 focus:ring-amber-100 transition-all">
                </div>

                <!-- Description -->
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Description du projet</label>
                    <textarea name="project_description" rows="4" placeholder="Décrivez votre projet, son utilité, vos objectifs..."
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white outline-none focus:ring-4 focus:ring-amber-100 transition-all"></textarea>
                </div>

                <!-- Document Upload -->
                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Document justificatif <span class="text-slate-300">(optionnel)</span></label>
                    <div class="border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl p-8 text-center hover:border-amber-400 transition-all cursor-pointer" onclick="document.getElementById('doc-input').click()">
                        <i class="fas fa-cloud-upload-alt text-3xl text-slate-300 dark:text-slate-600 mb-3 block"></i>
                        <p class="text-sm font-bold text-slate-500 dark:text-slate-400">Glissez un fichier ou <span class="text-amber-500">cliquez pour parcourir</span></p>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-2">PDF, DOC, DOCX, JPG — Max 5 Mo</p>
                        <p id="file-name" class="text-xs font-black text-indigo-600 mt-3 hidden"></p>
                    </div>
                    <input type="file" id="doc-input" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="hidden" onchange="showFileName(this)">
                </div>

                <!-- Info Banner -->
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-2xl p-6 flex items-start gap-4">
                    <i class="fas fa-info-circle text-amber-500 text-xl mt-0.5"></i>
                    <div class="text-sm text-amber-800 dark:text-amber-300">
                        <p class="font-black mb-1">Comment ça fonctionne ?</p>
                        <ol class="space-y-1 font-medium text-amber-700 dark:text-amber-400 list-decimal ml-4">
                            <li>Votre dossier est examiné par le Secrétaire</li>
                            <li>Le Trésorier valide la faisabilité financière</li>
                            <li>Le Super Administrateur accorde le prêt</li>
                            <li>Vous recevrez un email à chaque étape</li>
                        </ol>
                    </div>
                </div>

                <button type="submit" class="w-full py-5 bg-amber-500 hover:bg-amber-600 text-white font-black text-lg rounded-2xl shadow-xl shadow-amber-200 dark:shadow-none transition-all hover:scale-[1.01] active:scale-95">
                    <i class="fas fa-paper-plane mr-2"></i> Soumettre ma demande
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function showFileName(input) {
    const name = input.files[0]?.name;
    if (name) {
        const el = document.getElementById('file-name');
        el.textContent = '📎 ' + name;
        el.classList.remove('hidden');
    }
}
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
