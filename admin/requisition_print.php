<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$id = $_GET['id'] ?? 0;
$db = Database::getInstance();

$stmt = $db->prepare("
    SELECT r.*, u.full_name as requester, c.symbol, c.code as currency_code,
           appr.full_name as approved_by_name, pay.full_name as paid_by_name
    FROM requisitions r
    JOIN users u ON r.requester_id = u.id
    JOIN currencies c ON r.currency_id = c.id
    LEFT JOIN users appr ON r.approved_by = appr.id
    LEFT JOIN users pay ON r.paid_by = pay.id
    WHERE r.id = ?
");
$stmt->execute([$id]);
$req = $stmt->fetch();

if (!$req) {
    die("Demande introuvable.");
}

$pageTitle = "État de Besoin #" . $req['id'];
include __DIR__ . '/../templates/header.php';
?>

<div class="min-h-screen bg-white py-12 px-8 max-w-4xl mx-auto shadow-2xl my-10 print:m-0 print:shadow-none print:max-w-none">
    
    <!-- Report Header -->
    <div class="flex justify-between items-start border-b-4 border-slate-900 pb-10">
        <div class="flex items-center gap-6">
            <div class="w-20 h-20 bg-slate-900 rounded-3xl flex items-center justify-center text-white">
                <i class="fas fa-file-invoice-dollar text-4xl"></i>
            </div>
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter uppercase"><?php echo SITE_NAME; ?></h1>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.4em] mt-2">Logistique & Trésorerie</p>
            </div>
        </div>
        <div class="text-right">
            <h2 class="text-2xl font-black text-slate-900 uppercase">État de Besoin</h2>
            <p class="text-xs font-bold text-slate-500 mt-2 uppercase tracking-widest">Référence : #REQ-<?php echo str_pad($req['id'], 5, '0', STR_PAD_LEFT); ?></p>
        </div>
    </div>

    <!-- Main Info Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12 py-16">
        <div class="space-y-8">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Objet du besoin</p>
                <h3 class="text-2xl font-black text-slate-900"><?php echo Helpers::e($req['title']); ?></h3>
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Description</p>
                <p class="text-sm text-slate-600 font-medium leading-relaxed italic">
                    "<?php echo nl2br(Helpers::e($req['description'])); ?>"
                </p>
            </div>
        </div>

        <div class="bg-slate-50 rounded-[40px] p-10 border border-slate-100 flex flex-col justify-center items-center text-center">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4">Montant sollicité</p>
            <p class="text-5xl font-black text-slate-900">
                <?php echo number_format($req['estimated_cost'], $req['currency_code'] == 'USD' ? 2 : 0, '.', ' '); ?>
                <span class="text-xl opacity-40"><?php echo $req['symbol']; ?></span>
            </p>
            
            <div class="mt-8 px-6 py-2 rounded-full border-2 border-slate-200 text-[10px] font-black uppercase tracking-widest text-slate-500">
                Statut : <?php echo strtoupper($req['status']); ?>
            </div>
        </div>
    </div>

    <!-- Workflow Status -->
    <div class="border-t border-slate-100 py-12">
        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.4em] mb-10">Circuit de Validation</h4>
        
        <div class="grid grid-cols-3 gap-8">
            <!-- Requester -->
            <div class="text-center">
                <div class="w-16 h-16 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-slate-100 text-slate-400">
                    <i class="fas fa-user"></i>
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Émis par</p>
                <p class="text-sm font-black text-slate-900"><?php echo Helpers::e($req['requester']); ?></p>
                <p class="text-[9px] text-slate-400 font-bold mt-1"><?php echo date('d/m/Y H:i', strtotime($req['created_at'])); ?></p>
            </div>

            <!-- Treasury -->
            <div class="text-center group">
                <div class="w-16 h-16 <?php echo $req['approved_by_name'] ? 'bg-indigo-50 border-indigo-100 text-indigo-600' : 'bg-slate-50 border-slate-100 text-slate-200'; ?> rounded-2xl flex items-center justify-center mx-auto mb-4 border transition-all">
                    <i class="fas <?php echo $req['approved_by_name'] ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Visa Trésorerie</p>
                <p class="text-sm font-black text-slate-900"><?php echo $req['approved_by_name'] ?: 'En attente...'; ?></p>
                <?php if($req['approved_at']): ?>
                    <p class="text-[9px] text-slate-400 font-bold mt-1"><?php echo date('d/m/Y', strtotime($req['approved_at'])); ?></p>
                <?php endif; ?>
            </div>

            <!-- Caisse -->
            <div class="text-center">
                <div class="w-16 h-16 <?php echo $req['paid_by_name'] ? 'bg-emerald-50 border-emerald-100 text-emerald-600' : 'bg-slate-50 border-slate-100 text-slate-200'; ?> rounded-2xl flex items-center justify-center mx-auto mb-4 border transition-all">
                    <i class="fas <?php echo $req['paid_by_name'] ? 'fa-money-bill-check' : 'fa-hourglass-half'; ?>"></i>
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Décaissement Caisse</p>
                <p class="text-sm font-black text-slate-900"><?php echo $req['paid_by_name'] ?: 'Non payé'; ?></p>
                <?php if($req['paid_at']): ?>
                    <p class="text-[9px] text-slate-400 font-bold mt-1"><?php echo date('d/m/Y', strtotime($req['paid_at'])); ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- QR & Policy -->
    <div class="mt-16 bg-slate-900 rounded-[40px] p-12 text-white flex flex-col md:flex-row items-center gap-12">
        <div class="flex-1">
            <h4 class="text-xl font-black mb-4 tracking-tight">Politique de gestion interne</h4>
            <p class="text-xs text-slate-400 leading-relaxed">
                Ce document est une pièce justificative officielle. Toute dépense doit être accompagnée d'une facture ou d'un reçu tiers après exécution. Le décaissement ci-dessus a été validé selon les procédures de gouvernance du Hub Digital CELPA-J.
            </p>
        </div>
        <div class="bg-white p-4 rounded-3xl shrink-0">
            <img src="<?php echo Helpers::qrCode(SITE_URL . "/v/req/" . $req['id'], '120x120'); ?>" class="w-24 h-24">
        </div>
    </div>

    <!-- Floating Actions -->
    <div class="fixed bottom-10 right-10 flex gap-4 no-print">
        <button onclick="window.print()" class="w-16 h-16 bg-slate-900 text-white rounded-2xl shadow-2xl flex items-center justify-center hover:scale-110 active:scale-95 transition-all">
            <i class="fas fa-print text-xl"></i>
        </button>
        <button onclick="window.close()" class="w-16 h-16 bg-white text-slate-600 border border-slate-200 rounded-2xl shadow-xl flex items-center justify-center hover:bg-slate-50 transition-all">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<style>
@media print {
    body { background: white !important; }
    .no-print { display: none !important; }
    .shadow-2xl { box-shadow: none !important; }
    .my-10 { margin: 0 !important; }
}
</style>

<?php include __DIR__ . '/../templates/footer.php'; ?>
