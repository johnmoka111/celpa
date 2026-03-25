<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'logistique', 'admin']);

$db = Database::getInstance();

// Fetch Inventory Data
$items = $db->query("SELECT * FROM inventory ORDER BY category, item_name ASC")->fetchAll();

$pageTitle = "Rapport d'Inventaire";
include __DIR__ . '/../templates/header.php';
?>

<div class="min-h-screen bg-white py-12 px-8 max-w-5xl mx-auto shadow-xl my-10 print:m-0 print:shadow-none print:max-w-none">
    
    <!-- Report Header -->
    <div class="flex justify-between items-start border-b-4 border-slate-900 pb-8">
        <div class="flex items-center gap-6">
            <div class="w-20 h-20 bg-indigo-600 rounded-3xl flex items-center justify-center text-white">
                <i class="fas fa-boxes text-4xl"></i>
            </div>
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter uppercase"><?php echo SITE_NAME; ?></h1>
                <p class="text-xs font-black text-slate-400 uppercase tracking-[0.4em] mt-2">Département de la Logistique</p>
            </div>
        </div>
        <div class="text-right">
            <h2 class="text-2xl font-black text-slate-900 uppercase">État de l'Inventaire</h2>
            <p class="text-sm font-bold text-slate-500 mt-1">Généré le <?php echo date('d/m/Y H:i'); ?></p>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-6 my-12">
        <?php 
        $totalItems = count($items);
        $totalQty = 0;
        $lowStock = 0;
        $outOfStock = 0;
        $damagedTotal = 0;
        $lostTotal = 0;
        $categoryStats = [];
        
        foreach($items as $i) {
            $totalQty += $i['quantity'];
            $damagedTotal += $i['damaged_qty'];
            $lostTotal += $i['lost_qty'];
            if($i['quantity'] <= 0) $outOfStock++;
            elseif($i['quantity'] < 5) $lowStock++;
            
            if(!isset($categoryStats[$i['category']])) $categoryStats[$i['category']] = 0;
            $categoryStats[$i['category']] += $i['quantity'];
        }
        ?>
        <div class="p-6 bg-slate-50 rounded-[32px] border border-slate-100">
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Références</p>
            <p class="text-3xl font-black text-slate-900"><?php echo $totalItems; ?></p>
        </div>
        <div class="p-6 bg-amber-50 rounded-[32px] border border-amber-100 text-amber-600">
            <p class="text-[9px] font-black uppercase tracking-widest mb-1">Stock Faible</p>
            <p class="text-3xl font-black"><?php echo $lowStock; ?></p>
        </div>
        <div class="p-6 bg-red-50 rounded-[32px] border border-red-100 text-red-600">
            <p class="text-[9px] font-black uppercase tracking-widest mb-1">Ruptures</p>
            <p class="text-3xl font-black"><?php echo $outOfStock; ?></p>
        </div>
        <div class="p-6 bg-rose-50 rounded-[32px] border border-rose-100 text-rose-600">
            <p class="text-[9px] font-black uppercase tracking-widest mb-1">Cassés</p>
            <p class="text-3xl font-black"><?php echo $damagedTotal; ?></p>
        </div>
        <div class="p-6 bg-orange-50 rounded-[32px] border border-orange-100 text-orange-600">
            <p class="text-[9px] font-black uppercase tracking-widest mb-1">Perdus</p>
            <p class="text-3xl font-black"><?php echo $lostTotal; ?></p>
        </div>
    </div>

    <!-- Category Distribution -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-16">
        <?php foreach($categoryStats as $cat => $qty): 
            $percent = ($totalQty > 0) ? round(($qty / $totalQty) * 100) : 0;
        ?>
        <div class="p-4 bg-white border border-slate-100 rounded-2xl">
            <div class="flex justify-between items-center mb-2">
                <span class="text-[10px] font-black text-slate-400 uppercase"><?php echo Helpers::e($cat); ?></span>
                <span class="text-[10px] font-black text-indigo-600"><?php echo $percent; ?>%</span>
            </div>
            <div class="w-full h-1.5 bg-slate-50 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-600" style="width: <?php echo $percent; ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Data Table -->
    <div class="space-y-12">
        <?php 
        $groupedItems = [];
        foreach($items as $item) {
            $groupedItems[$item['category']][] = $item;
        }
        
        foreach($groupedItems as $category => $catItems):
        ?>
        <div class="overflow-hidden bg-white rounded-3xl border border-slate-100">
            <div class="px-8 py-4 bg-slate-900 flex justify-between items-center">
                <h3 class="text-xs font-black text-white uppercase tracking-[0.2em]"><?php echo Helpers::e($category); ?></h3>
                <span class="text-[10px] text-white/50 font-bold uppercase tracking-widest"><?php echo count($catItems); ?> Articles répertoriés</span>
            </div>
            
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-400 border-b border-slate-100">
                        <th class="px-8 py-4 text-[9px] font-black uppercase tracking-widest">Article / Description</th>
                        <th class="px-8 py-4 text-[9px] font-black uppercase tracking-widest text-center">En Stock</th>
                        <th class="px-8 py-4 text-[9px] font-black uppercase tracking-widest text-center">Cassés</th>
                        <th class="px-8 py-4 text-[9px] font-black uppercase tracking-widest text-center">Perdus</th>
                        <th class="px-8 py-4 text-[9px] font-black uppercase tracking-widest text-right">Statut Qualité</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($catItems as $t): 
                        $statusClass = 'text-emerald-500 bg-emerald-50';
                        $statusText = 'Opérationnel';
                        if($t['quantity'] <= 0) { $statusClass = 'text-red-500 bg-red-50'; $statusText = 'Critique'; }
                        elseif($t['quantity'] < 5) { $statusClass = 'text-amber-500 bg-amber-50'; $statusText = 'Vigilance'; }
                    ?>
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-8 py-5">
                            <p class="text-sm font-black text-slate-900"><?php echo Helpers::e($t['item_name']); ?></p>
                            <p class="text-[9px] text-slate-400 font-bold mt-1">MAJ : <?php echo date('d/m/Y', strtotime($t['last_updated'])); ?></p>
                        </td>
                        <td class="px-8 py-5 text-center">
                            <span class="text-lg font-black text-slate-900"><?php echo $t['quantity']; ?></span>
                            <span class="text-[10px] font-bold text-slate-400 ml-1"><?php echo $t['unit']; ?></span>
                        </td>
                        <td class="px-8 py-5 text-center font-bold text-red-500"><?php echo $t['damaged_qty']; ?></td>
                        <td class="px-8 py-5 text-center font-bold text-orange-500"><?php echo $t['lost_qty']; ?></td>
                        <td class="px-8 py-5 text-right">
                            <span class="px-4 py-1.5 rounded-full text-[9px] font-black uppercase tracking-widest <?php echo $statusClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Validation Signatures -->
    <div class="mt-24 grid grid-cols-3 gap-12">
        <div class="text-center">
            <div class="h-24 flex items-center justify-center italic text-slate-200 text-sm">Espace signature</div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest border-t border-slate-200 pt-4">Le Responsable Matériel</p>
        </div>
        <div class="text-center">
            <div class="h-24 flex items-center justify-center italic text-slate-200 text-sm">Espace signature</div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest border-t border-slate-200 pt-4">Le Logisticier Hub</p>
        </div>
        <div class="text-center">
            <div class="h-24 flex items-center justify-center italic text-slate-200 text-sm">Visa de l'Administration</div>
            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest border-t border-slate-200 pt-4">Coordination Hub</p>
        </div>
    </div>

    <!-- Footer -->
    <div class="mt-20 pt-8 border-t border-slate-100 text-center">
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">Ce document constitue l'inventaire officiel du patrimoine de la Jeunesse.</p>
    </div>

    <!-- Floating Actions -->
    <div class="fixed bottom-10 right-10 flex gap-4 no-print">
        <button onclick="window.print()" class="w-16 h-16 bg-indigo-600 text-white rounded-2xl shadow-2xl flex items-center justify-center hover:scale-110 transition-all">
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
    .shadow-xl { box-shadow: none !important; }
    .my-10 { margin: 0 !important; }
}
</style>

<?php include __DIR__ . '/../templates/footer.php'; ?>
