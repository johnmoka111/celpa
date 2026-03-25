<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'protocole', 'admin']);

$db = Database::getInstance();
$pageTitle = "Gestion des Événements";

$success = '';
$error = '';

// Handle Event Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {
    $title = trim($_POST['title']);
    $type = $_POST['type'];
    $event_date = $_POST['event_date'];
    $description = $_POST['description'] ?? '';
    $cover_image = null;

    try {
        // Handle File Upload
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/events/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExtension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
            $fileName = bin2hex(random_bytes(10)) . '.' . $fileExtension;
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $targetPath)) {
                $cover_image = 'uploads/events/' . $fileName;
            }
        }

        // Check for duplicates (Same title and date)
        $check = $db->prepare("SELECT id FROM events WHERE title = ? AND event_date = ?");
        $check->execute([$title, $event_date]);
        if ($check->fetch()) {
            throw new Exception("Un événement avec ce titre existe déjà pour cette date.");
        }

        $stmt = $db->prepare("INSERT INTO events (title, type, event_date, cover_image, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $type, $event_date, $cover_image, $description]);
        
        Auth::logActivity($_SESSION['user_id'], "Création événement : $title", 'events');
        
        // Redirect to prevent form resubmission
        $_SESSION['success_msg'] = "Événement créé avec succès !";
        header("Location: events.php");
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get message from session if exists
if (isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

// Fetch Events with Attendance Counts
$events = $db->query("
    SELECT e.*, 
    (SELECT COUNT(*) FROM attendance WHERE event_id = e.id) as total_attendance,
    (SELECT COUNT(*) FROM attendance WHERE event_id = e.id AND participant_type = 'member') as member_count,
    (SELECT COUNT(*) FROM attendance WHERE event_id = e.id AND participant_type = 'visitor') as visitor_count
    FROM events e 
    ORDER BY e.event_date DESC
")->fetchAll();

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

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h1 class="text-3xl font-black text-slate-900 dark:text-white">Registre des Présences</h1>
            <p class="text-slate-500 dark:text-slate-400 font-bold mt-1">Suivi de la participation aux cultes et activités.</p>
        </div>
        <div class="flex gap-4">
             <a href="attendance_scan.php" class="px-8 py-4 bg-slate-900 dark:bg-indigo-600 text-white font-black rounded-2xl shadow-xl hover:bg-black dark:hover:bg-indigo-700 transition-all flex items-center gap-3">
                <i class="fas fa-qrcode"></i> Lancer le Scan
            </a>
            <button onclick="document.getElementById('modal-add-event').classList.remove('hidden')" class="px-8 py-4 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-black rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm hover:bg-slate-50 transition-all flex items-center gap-3">
                <i class="fas fa-plus"></i> Créer Activité
            </button>
        </div>
    </div>

    <!-- Events List -->
    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-8 border-b border-slate-50 dark:border-slate-800">
            <h3 class="text-xl font-black text-slate-900 dark:text-white">Historique des Présences</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 dark:bg-slate-800/50">
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Date & Événement</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Type</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Membres</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest">Visiteurs</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Total</th>
                        <th class="px-8 py-5 text-[11px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                    <?php if(empty($events)): ?>
                        <tr><td colspan="6" class="px-8 py-10 text-center text-slate-400 font-bold">Aucun événement enregistré.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($events as $e): ?>
                    <tr class="group hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-all">
                        <td class="px-8 py-5">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center text-xs font-black">
                                    <?php echo date('d', strtotime($e['event_date'])); ?>
                                </div>
                                <div>
                                    <p class="text-sm font-black text-slate-900 dark:text-white"><?php echo Helpers::e($e['title']); ?></p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase"><?php echo date('M Y', strtotime($e['event_date'])); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-8 py-5">
                            <span class="px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-black uppercase rounded-full"><?php echo Helpers::e($e['type']); ?></span>
                        </td>
                        <td class="px-8 py-5">
                            <span class="text-sm font-bold text-slate-600 dark:text-slate-400"><?php echo $e['member_count']; ?></span>
                        </td>
                         <td class="px-8 py-5">
                            <span class="text-sm font-bold text-slate-600 dark:text-slate-400"><?php echo $e['visitor_count']; ?></span>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <span class="text-lg font-black text-indigo-600"><?php echo $e['total_attendance']; ?></span>
                        </td>
                        <td class="px-8 py-5 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="attendance_view.php?id=<?php echo $e['id']; ?>" class="w-10 h-10 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-lg flex items-center justify-center hover:bg-indigo-600 hover:text-white transition-all">
                                    <i class="fas fa-eye text-xs"></i>
                                </a>
                                <button class="w-10 h-10 bg-slate-50 dark:bg-slate-800 text-slate-400 rounded-lg flex items-center justify-center hover:bg-slate-900 hover:text-white transition-all">
                                    <i class="fas fa-download text-xs"></i>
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

<!-- Add Event Modal -->
<div id="modal-add-event" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-[100] flex items-center justify-center p-6 hidden">
    <div class="bg-white dark:bg-slate-900 w-full max-w-5xl rounded-[48px] shadow-2xl overflow-hidden animate-fade-in relative max-h-[90vh] overflow-y-auto">
        <button onclick="document.getElementById('modal-add-event').classList.add('hidden')" class="absolute top-8 right-8 w-12 h-12 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-2xl flex items-center justify-center hover:bg-red-50 dark:hover:bg-red-900/40 hover:text-red-500 transition-all">
            <i class="fas fa-times"></i>
        </button>

        <form action="events.php" method="POST" enctype="multipart/form-data" class="p-10 md:p-14">
            <h2 class="text-3xl font-black text-slate-900 dark:text-white mb-2">Nouvel Événement</h2>
            <p class="text-slate-500 dark:text-slate-400 font-medium mb-10">Enregistrez une séance pour le pointage.</p>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">
                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Titre de l'activité</label>
                        <input type="text" name="title" required placeholder="ex: Culte de Jeunesse du 12/03" 
                            class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Type</label>
                            <select name="type" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                                <option value="Culte">Culte</option>
                                <option value="Répétition">Répétition</option>
                                <option value="Réunion">Réunion</option>
                                <option value="Sport">Sport</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Date</label>
                            <input type="date" name="event_date" required value="<?php echo date('Y-m-d'); ?>"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Photo de Couverture</label>
                        <div class="relative group cursor-pointer">
                            <input type="file" name="cover_image" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                            <div class="w-full p-8 border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-2xl bg-slate-50 dark:bg-slate-800/50 flex flex-col items-center justify-center group-hover:border-indigo-500 transition-all">
                                <i class="fas fa-image text-3xl text-slate-300 mb-2 group-hover:text-indigo-500"></i>
                                <span class="text-xs font-bold text-slate-400 group-hover:text-indigo-500">Cliquez pour ajouter une photo</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Description / Programme</label>
                    <textarea name="description" id="event-description" class="hidden"></textarea>
                </div>
            </div>

            <button type="submit" name="add_event" class="w-full mt-10 py-5 bg-indigo-600 text-white font-black text-xl rounded-2xl shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all">
                Créer l'activité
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

<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    tinymce.init({
        selector: '#event-description',
        height: 300,
        plugins: 'lists link image table code help wordcount',
        toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | removeformat | help',
        content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; font-size: 14px; }',
        skin: (window.matchMedia('(prefers-color-scheme: dark)').matches || document.documentElement.classList.contains('dark')) ? 'oxide-dark' : 'oxide',
        content_css: (window.matchMedia('(prefers-color-scheme: dark)').matches || document.documentElement.classList.contains('dark')) ? 'dark' : 'default'
    });
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
