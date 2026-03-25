<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'tresorier', 'secretaire']);

$db = Database::getInstance();
$pageTitle = "Demandes de Prêt COSE-J";
$role = $_SESSION['role_slug'];

$success = '';
$error   = '';

// ═══════════════════════════════════════════
// ACTIONS : Workflow approvals
// ═══════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $loan_id   = (int)($_POST['loan_id'] ?? 0);
    $loan_stmt = $db->prepare("SELECT lr.*, m.full_name, m.email FROM loan_requests lr JOIN members m ON lr.user_id = m.id WHERE lr.id = ?");
    $loan_stmt->execute([$loan_id]);
    $loan = $loan_stmt->fetch();

    if (!$loan) { $error = "Demande introuvable."; }
    else {
        switch ($action) {
            // ── Secrétaire marque comme étudié ──
            case 'review':
                Auth::requireRole(['super_admin', 'secretaire']);
                $db->prepare("UPDATE loan_requests SET analysis_status='reviewed', reviewed_by=?, reviewed_at=NOW() WHERE id=?")
                   ->execute([$_SESSION['user_id'], $loan_id]);
                Auth::logActivity($_SESSION['user_id'], "Prêt COSE-J #{$loan_id} marqué comme analysé", 'cosej');
                $success = "Dossier marqué comme analysé. En attente validation du Trésorier.";
                break;

            // ── Trésorier valide ──
            case 'validate_manager':
                Auth::requireRole(['super_admin', 'tresorier']);
                $db->prepare("UPDATE loan_requests SET analysis_status='reviewed', validated_by_manager=?, validated_at=NOW() WHERE id=?")
                   ->execute([$_SESSION['user_id'], $loan_id]);
                Auth::logActivity($_SESSION['user_id'], "Prêt COSE-J #{$loan_id} validé par le gestionnaire", 'cosej');
                $success = "Validation confirmée. En attente d'approbation finale de l'Admin.";
                break;

            // ── Super Admin approuve ──
            case 'approve':
                Auth::requireRole(['super_admin']);
                $domain  = Helpers::e($loan['project_domain']);
                $amount  = number_format($loan['amount_requested'], 2);
                $currency = $loan['currency_code'] ?? 'USD';

                $official_msg = "Un montant de {$amount} {$currency} a été retiré de la caisse COSE-J pour soutenir un projet dans le domaine de {$domain}. — CELPA-J Digital Hub, " . date('d/m/Y');

                $db->prepare("UPDATE loan_requests SET analysis_status='approved', approved_by_admin=?, approved_at=NOW(), official_message=? WHERE id=?")
                   ->execute([$_SESSION['user_id'], $official_msg, $loan_id]);

                // Enregistrer le retrait dans les transactions COSE-J
                $currId = $db->query("SELECT id FROM currencies WHERE code='USD' LIMIT 1")->fetchColumn() ?: 1;
                $db->prepare("INSERT INTO transactions (type,category,amount,currency_id,description,source_module,recorded_by) VALUES ('expense','Prêt COSE-J',?,?,?,?,?)")
                   ->execute([$loan['amount_requested'], $currId, "Prêt approuvé : domaine {$domain} (Réf. #{$loan_id})", 'cosej', $_SESSION['user_id']]);

                // Email au membre (PHP mail — simple)
                $to      = $loan['email'] ?? '';
                $subject = "Votre demande de prêt COSE-J — Approuvée ✅";
                $body    = "Bonjour {$loan['full_name']},\n\nVotre demande de prêt de {$amount} {$currency} pour le projet « {$domain} » a été approuvée.\n\nMessage officiel : {$official_msg}\n\nMerci pour votre confiance.\n— CELPA-J Digital Hub";
                if ($to) @mail($to, $subject, $body, "From: noreply@celpa-j.org\r\nContent-Type: text/plain; charset=UTF-8");

                Auth::logActivity($_SESSION['user_id'], "Prêt COSE-J #{$loan_id} APPROUVÉ", 'cosej');
                $success = "Prêt approuvé ! Retrait enregistré automatiquement dans les transactions.";
                break;

            // ── Rejeter ──
            case 'reject':
                $reason = $_POST['rejection_reason'] ?? 'Dossier non conforme';
                $db->prepare("UPDATE loan_requests SET analysis_status='rejected', rejection_reason=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?")
                   ->execute([$reason, $_SESSION['user_id'], $loan_id]);
                // Email de rejet
                $to = $loan['email'] ?? '';
                if ($to) @mail($to, "Demande de prêt COSE-J — Refusée", "Bonjour {$loan['full_name']},\n\nVotre demande de prêt a été refusée.\nMotif : {$reason}\n\n— CELPA-J", "From: noreply@celpa-j.org");
                Auth::logActivity($_SESSION['user_id'], "Prêt COSE-J #{$loan_id} rejeté", 'cosej');
                $success = "Demande rejetée. Le membre sera notifié.";
                break;
        }
    }
    if ($success) { header("Location: loan_requests.php?msg=" . urlencode($success)); exit; }
}

// Success from redirect
if (isset($_GET['msg'])) $success = $_GET['msg'];

// ═══════════════════════════════════════════
// FILTRES
// ═══════════════════════════════════════════
$filterStatus = $_GET['status'] ?? 'all';
$whereClause  = ($filterStatus !== 'all') ? "WHERE lr.analysis_status = '{$filterStatus}'" : '';

// ═══════════════════════════════════════════
// FETCH DATA
// ═══════════════════════════════════════════
$loans = $db->query("
    SELECT lr.*, 
           m.full_name, m.matricule, m.email,
           c.code as currency_code, c.symbol as currency_symbol,
           reviewer.full_name   as reviewer_name,
           validator.full_name  as validator_name,
           approver.full_name   as approver_name
    FROM loan_requests lr
    JOIN members m   ON lr.user_id = m.id
    LEFT JOIN currencies c ON lr.currency_id = c.id
    LEFT JOIN users reviewer  ON lr.reviewed_by = reviewer.id
    LEFT JOIN users validator ON lr.validated_by_manager = validator.id
    LEFT JOIN users approver  ON lr.approved_by_admin = approver.id
    {$whereClause}
    ORDER BY lr.created_at DESC
")->fetchAll();

// Stats
$stats = $db->query("
    SELECT 
        COUNT(*) as total,
        SUM(analysis_status='pending')  as nb_pending,
        SUM(analysis_status='reviewed') as nb_reviewed,
        SUM(analysis_status='approved') as nb_approved,
        SUM(analysis_status='rejected') as nb_rejected,
        COALESCE(SUM(CASE WHEN analysis_status='approved' THEN amount_requested END),0) as total_approved
    FROM loan_requests
")->fetch();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="space-y-10">

<?php if ($success): ?>
<div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-8 py-5 rounded-2xl flex items-center gap-4 font-bold">
    <i class="fas fa-check-circle text-xl"></i> <?php echo Helpers::e($success); ?>
</div>
<?php endif; ?>

<!-- ═══ STATS ═══ -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-6">
    <?php
    $cards = [
        ['Total demandes',   $stats['total'],        'fa-file-alt',   'from-slate-700 to-slate-900'],
        ['En attente',       $stats['nb_pending'],   'fa-clock',      'from-amber-500 to-orange-600'],
        ['En analyse',       $stats['nb_reviewed'],  'fa-search',     'from-blue-500 to-indigo-600'],
        ['Approuvées',       $stats['nb_approved'],  'fa-check',      'from-emerald-500 to-teal-600'],
        ['Rejetées',         $stats['nb_rejected'],  'fa-times',      'from-red-500 to-rose-600'],
    ];
    foreach ($cards as [$label, $val, $icon, $grad]): ?>
    <div class="bg-gradient-to-br <?php echo $grad; ?> p-6 rounded-[28px] text-white shadow-xl">
        <i class="fas <?php echo $icon; ?> text-2xl opacity-80 mb-3 block"></i>
        <p class="text-3xl font-black"><?php echo $val; ?></p>
        <p class="text-[10px] font-black uppercase tracking-widest opacity-70 mt-1"><?php echo $label; ?></p>
    </div>
    <?php endforeach; ?>
</div>

<!-- ═══ FILTER TABS ─ TABLE ═══ -->
<div class="bg-white dark:bg-slate-900 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
    <div class="p-8 border-b border-slate-50 dark:border-slate-800 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Dossiers de Prêt</h2>
            <p class="text-sm text-slate-400 font-medium mt-1">Workflow : Soumission → Secrétaire → Trésorier → Admin</p>
        </div>
        <!-- Status Filter Tabs -->
        <div class="flex flex-wrap gap-2">
            <?php
            $tabs = ['all'=>['Tous','slate'], 'pending'=>['En attente','amber'], 'reviewed'=>['En analyse','indigo'], 'approved'=>['Approuvés','emerald'], 'rejected'=>['Rejetés','red']];
            foreach($tabs as $val => [$lbl, $col]):
                $active = $filterStatus === $val;
            ?>
            <a href="?status=<?php echo $val; ?>" class="px-4 py-2 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all
                <?php echo $active ? "bg-{$col}-600 text-white shadow-lg" : "bg-{$col}-50 dark:bg-slate-800 text-{$col}-700 dark:text-slate-400 hover:bg-{$col}-100"; ?>">
                <?php echo $lbl; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-slate-50/50 dark:bg-slate-800/30">
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Membre</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Projet / Domaine</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Montant</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Document</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Statut</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Date</th>
                    <th class="px-8 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                <?php if (empty($loans)): ?>
                <tr><td colspan="7" class="text-center py-20 text-slate-400 font-bold">
                    <i class="fas fa-inbox text-4xl mb-4 block opacity-30"></i> Aucune demande de prêt.
                </td></tr>
                <?php endif; ?>
                <?php foreach($loans as $l):
                    $statusMap = [
                        'pending'  => ['bg-amber-100 text-amber-700',   'fa-clock',        'En attente'],
                        'reviewed' => ['bg-blue-100 text-blue-700',     'fa-search',       'En analyse'],
                        'approved' => ['bg-emerald-100 text-emerald-700','fa-check-circle', 'Approuvé'],
                        'rejected' => ['bg-red-100 text-red-600',       'fa-times-circle', 'Rejeté'],
                    ];
                    [$sc, $si, $sl] = $statusMap[$l['analysis_status']] ?? $statusMap['pending'];
                ?>
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-all">
                    <td class="px-8 py-5">
                        <p class="font-black text-slate-900 dark:text-white text-sm"><?php echo Helpers::e($l['full_name']); ?></p>
                        <p class="text-[10px] text-slate-400 font-bold uppercase"><?php echo Helpers::e($l['matricule']); ?></p>
                    </td>
                    <td class="px-8 py-5">
                        <p class="font-bold text-slate-800 dark:text-slate-200 text-sm max-w-[180px] truncate"><?php echo Helpers::e($l['project_domain']); ?></p>
                        <?php if ($l['project_description']): ?>
                        <p class="text-[10px] text-slate-400 max-w-[160px] truncate"><?php echo Helpers::e($l['project_description']); ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-8 py-5">
                        <p class="font-black text-indigo-600 dark:text-indigo-400">
                            <?php echo number_format($l['amount_requested'], 2); ?>
                            <span class="text-xs font-bold opacity-60"><?php echo $l['currency_code'] ?? 'USD'; ?></span>
                        </p>
                    </td>
                    <td class="px-8 py-5">
                        <?php if ($l['document_path']): ?>
                        <a href="<?php echo SITE_URL . '/' . $l['document_path']; ?>" target="_blank"
                            class="inline-flex items-center gap-2 px-3 py-1.5 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 rounded-xl text-xs font-black hover:bg-indigo-100 transition-all">
                            <i class="fas fa-file-pdf"></i> Voir doc.
                        </a>
                        <?php else: ?>
                        <span class="text-[10px] text-slate-300 font-bold italic">Aucun doc.</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-8 py-5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-black <?php echo $sc; ?>">
                            <i class="fas <?php echo $si; ?>"></i> <?php echo $sl; ?>
                        </span>
                        <!-- Workflow trail -->
                        <div class="mt-1.5 space-y-0.5">
                            <?php if ($l['reviewer_name']): ?><p class="text-[9px] text-slate-400">✓ Analysé: <?php echo Helpers::e($l['reviewer_name']); ?></p><?php endif; ?>
                            <?php if ($l['validator_name']): ?><p class="text-[9px] text-slate-400">✓ Validé: <?php echo Helpers::e($l['validator_name']); ?></p><?php endif; ?>
                            <?php if ($l['approver_name']): ?><p class="text-[9px] text-emerald-600 font-bold">✅ Approuvé: <?php echo Helpers::e($l['approver_name']); ?></p><?php endif; ?>
                            <?php if ($l['rejection_reason']): ?><p class="text-[9px] text-red-500">✗ <?php echo Helpers::e($l['rejection_reason']); ?></p><?php endif; ?>
                        </div>
                    </td>
                    <td class="px-8 py-5 text-[11px] text-slate-400 font-bold">
                        <?php echo date('d/m/Y', strtotime($l['created_at'])); ?>
                    </td>
                    <td class="px-8 py-5">
                        <div class="flex flex-col gap-2">
                            <!-- Voir détail / message officiel -->
                            <button onclick="showDetail(<?php echo htmlspecialchars(json_encode($l)); ?>)"
                                class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-lg text-xs font-black hover:bg-slate-200 transition-all">
                                <i class="fas fa-eye mr-1"></i> Détail
                            </button>

                            <?php if ($l['analysis_status'] === 'pending' && Auth::hasRole(['super_admin','secretaire'])): ?>
                            <form method="POST">
                                <input type="hidden" name="loan_id" value="<?php echo $l['id']; ?>">
                                <input type="hidden" name="action" value="review">
                                <button class="w-full px-3 py-1.5 bg-blue-600 text-white rounded-lg text-xs font-black hover:bg-blue-700 transition-all">
                                    <i class="fas fa-search mr-1"></i> Marquer analysé
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($l['analysis_status'] === 'reviewed' && !$l['validated_by_manager'] && Auth::hasRole(['super_admin','tresorier'])): ?>
                            <form method="POST">
                                <input type="hidden" name="loan_id" value="<?php echo $l['id']; ?>">
                                <input type="hidden" name="action" value="validate_manager">
                                <button class="w-full px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-black hover:bg-indigo-700 transition-all">
                                    <i class="fas fa-stamp mr-1"></i> Valider (Trésorier)
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($l['analysis_status'] === 'reviewed' && $l['validated_by_manager'] && Auth::hasRole(['super_admin'])): ?>
                            <form method="POST">
                                <input type="hidden" name="loan_id" value="<?php echo $l['id']; ?>">
                                <input type="hidden" name="action" value="approve">
                                <button class="w-full px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-black hover:bg-emerald-700 transition-all">
                                    <i class="fas fa-check-double mr-1"></i> Approuver
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if (!in_array($l['analysis_status'],['approved','rejected'])): ?>
                            <button onclick="showReject(<?php echo $l['id']; ?>)"
                                class="px-3 py-1.5 bg-red-50 dark:bg-red-900/20 text-red-600 rounded-lg text-xs font-black hover:bg-red-100 transition-all">
                                <i class="fas fa-times mr-1"></i> Rejeter
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<!-- ═══ MODALS ═══ -->

<!-- Detail Modal -->
<div id="modal-detail" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] items-center justify-center p-6 hidden flex">
    <div class="bg-white dark:bg-slate-900 w-full max-w-2xl rounded-[40px] shadow-2xl p-10 relative">
        <button onclick="document.getElementById('modal-detail').classList.add('hidden')" class="absolute top-6 right-6 w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>
        <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-8">📄 Détail de la Demande</h3>
        <dl class="space-y-4" id="detail-content"></dl>
        <!-- Official Message Box -->
        <div id="official-msg-box" class="hidden mt-6 p-6 bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800 rounded-2xl">
            <p class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-2">📢 Message officiel publié</p>
            <p id="official-msg-text" class="text-sm font-bold text-indigo-900 dark:text-indigo-200 leading-relaxed italic"></p>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="modal-reject" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] items-center justify-center p-6 hidden flex">
    <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-[40px] shadow-2xl p-10 relative">
        <button onclick="document.getElementById('modal-reject').classList.add('hidden')" class="absolute top-6 right-6 w-10 h-10 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>
        <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-2">Rejeter cette demande</h3>
        <p class="text-slate-400 font-medium text-sm mb-8">Le membre recevra un email avec le motif de rejet.</p>
        <form method="POST" class="space-y-6">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="loan_id" id="reject-loan-id">
            <div>
                <label class="text-xs font-black text-slate-400 uppercase tracking-widest">Motif du rejet</label>
                <textarea name="rejection_reason" rows="4" required placeholder="Expliquez le motif de rejet..."
                    class="mt-2 w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-700 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-red-100 outline-none transition-all"></textarea>
            </div>
            <button type="submit" class="w-full py-4 bg-red-600 text-white font-black rounded-2xl hover:bg-red-700 transition-all">
                <i class="fas fa-times-circle mr-2"></i> Confirmer le rejet
            </button>
        </form>
    </div>
</div>

<script>
function showDetail(loan) {
    const fields = [
        ['Membre',          loan.full_name + ' (' + loan.matricule + ')'],
        ['Domaine projet',  loan.project_domain],
        ['Description',     loan.project_description || '—'],
        ['Montant demandé', parseFloat(loan.amount_requested).toFixed(2) + ' ' + (loan.currency_code || 'USD')],
        ['Date soumission', loan.created_at?.substring(0,10)],
        ['Statut',          loan.analysis_status],
    ];
    let html = '';
    fields.forEach(([k,v]) => {
        html += `<div class="flex justify-between gap-4 py-3 border-b border-slate-50 dark:border-slate-800">
            <dt class="text-[10px] font-black text-slate-400 uppercase tracking-widest">${k}</dt>
            <dd class="text-sm font-bold text-slate-900 dark:text-white text-right max-w-[60%]">${v}</dd>
        </div>`;
    });
    document.getElementById('detail-content').innerHTML = html;

    const msgBox = document.getElementById('official-msg-box');
    if (loan.official_message) {
        document.getElementById('official-msg-text').textContent = loan.official_message;
        msgBox.classList.remove('hidden');
    } else {
        msgBox.classList.add('hidden');
    }
    document.getElementById('modal-detail').classList.remove('hidden');
}

function showReject(id) {
    document.getElementById('reject-loan-id').value = id;
    document.getElementById('modal-reject').classList.remove('hidden');
}
</script>

<?php
echo '</div></main></div>';
include __DIR__ . '/../templates/footer.php';
?>
