<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'secretaire']);

$db = Database::getInstance();
$success = '';
$error = '';

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'] ?? '';
    $gender = $_POST['gender'] ?? 'M';
    $dob = $_POST['dob'] ?? null;
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    $fatherName = $_POST['father_name'] ?? '';
    $motherName = $_POST['mother_name'] ?? '';
    $emergencyContact = $_POST['emergency_contact'] ?? '';
    $emergencyPhone = $_POST['emergency_phone'] ?? '';
    $post = $_POST['post'] ?? '';
    $status = $_POST['status'] ?? 'pending';

    if (empty($fullName)) {
        $error = "Le nom complet est obligatoire.";
    } else {
        try {
            $db->beginTransaction();

            // Generate unique Matricule: CELPA-YYYY-RAND
            $year = date('Y');
            $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $matricule = "CLP-" . $year . "-" . $random;

            // Check if matricule exists (rare)
            $stmt = $db->prepare("SELECT id FROM members WHERE matricule = ?");
            $stmt->execute([$matricule]);
            if ($stmt->fetch()) {
                 $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                 $matricule = "CLP-" . $year . "-" . $random;
            }

            // Photo Upload
            $photoPath = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../uploads/members/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileExt = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $fileName = 'mbr_' . time() . '_' . mt_rand(100, 999) . '.' . $fileExt;
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                    $photoPath = 'uploads/members/' . $fileName;
                }
            }

            $sql = "INSERT INTO members (matricule, full_name, photo, gender, dob, address, phone, email, father_name, mother_name, emergency_contact, emergency_phone, post, status, registered_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $matricule, $fullName, $photoPath, $gender, $dob, $address, $phone, $email, 
                $fatherName, $motherName, $emergencyContact, $emergencyPhone, $post, $status, $_SESSION['user_id']
            ]);

            $memberId = $db->lastInsertId();
            $db->commit();
            
            // Log action
            Auth::logActivity($_SESSION['user_id'], 'Added member: ' . $fullName, 'identity', 'Matricule: ' . $matricule);
            
            $success = "Membre enregistré avec succès ! Matricule : <strong>" . $matricule . "</strong>";
            
            // Redirect after 2s
            header("refresh:2;url=members.php");
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}

$pageTitle = "Ajouter un Membre";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="max-w-5xl mx-auto">
    <!-- Feedback Messages -->
    <?php if ($success): ?>
        <div class="mb-8 p-6 bg-emerald-50 dark:bg-emerald-900/20 border-l-4 border-emerald-500 text-emerald-700 dark:text-emerald-400 rounded-2xl flex items-center shadow-sm animate-bounce-short">
            <i class="fas fa-check-circle text-2xl mr-4"></i>
            <div>
                <p class="font-extrabold text-lg"><?php echo $success; ?></p>
                <p class="text-sm opacity-80">Redirection vers la liste des membres...</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="mb-8 p-6 bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 text-red-700 dark:text-red-400 rounded-2xl flex items-center shadow-sm">
            <i class="fas fa-exclamation-circle text-2xl mr-4"></i>
            <p class="font-extrabold text-lg"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <form action="member_add.php" method="POST" enctype="multipart/form-data" class="space-y-8 pb-10">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Panel: Profile Photo & Status -->
            <div class="space-y-8">
                <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col items-center">
                    <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-widest mb-8">Photo d'Identité</h3>
                    <div class="relative group">
                        <div class="w-48 h-48 rounded-[48px] overflow-hidden bg-slate-50 dark:bg-slate-800 ring-8 ring-slate-50 dark:ring-slate-800/50 shadow-inner mb-6 transition-all group-hover:ring-indigo-50 dark:group-hover:ring-indigo-900/20">
                            <div id="photo-placeholder" class="w-full h-full flex items-center justify-center text-slate-300 dark:text-slate-700">
                                <i class="fas fa-user text-6xl"></i>
                            </div>
                            <img id="photo-preview" src="#" class="w-full h-full object-cover hidden">
                        </div>
                        <label for="photo-input" class="absolute bottom-4 right-4 w-12 h-12 bg-indigo-600 text-white rounded-2xl flex items-center justify-center shadow-lg cursor-pointer hover:bg-indigo-700 transition-all transform hover:scale-110 active:scale-95">
                            <i class="fas fa-camera"></i>
                            <input type="file" name="photo" id="photo-input" class="hidden" accept="image/*">
                        </label>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800">
                    <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-widest mb-6">Statut du Membre</h3>
                    <div class="space-y-3">
                        <label class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 cursor-pointer border-2 border-transparent has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 dark:has-[:checked]:bg-emerald-950 transition-all group">
                            <input type="radio" name="status" value="active" class="hidden" checked>
                            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-700 flex items-center justify-center text-emerald-500 shadow-sm transition-colors group-has-[:checked]:bg-emerald-500 group-has-[:checked]:text-white">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <span class="font-extrabold text-slate-700 dark:text-slate-300">Actif</span>
                        </label>
                        <label class="flex items-center gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800 cursor-pointer border-2 border-transparent has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 dark:has-[:checked]:bg-amber-950 transition-all group">
                            <input type="radio" name="status" value="pending" class="hidden">
                            <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-700 flex items-center justify-center text-amber-500 shadow-sm transition-colors group-has-[:checked]:bg-amber-500 group-has-[:checked]:text-white">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <span class="font-extrabold text-slate-700 dark:text-slate-300">En attente</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right Panel: Data Sections -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Section 1: Identity -->
                <div class="bg-white dark:bg-slate-900 p-10 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-slate-900 dark:text-white">Informations Personnelles</h3>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="md:col-span-2 space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Nom Complet</label>
                            <input type="text" name="full_name" required placeholder="Nom, Postnome et Prénom"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Sexe</label>
                            <select name="gender" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all appearance-none">
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Date de Naissance</label>
                            <input type="date" name="dob"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Téléphone</label>
                            <input type="text" name="phone" placeholder="+243..."
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Poste / Fonction</label>
                            <input type="text" name="post" placeholder="ex: Choriste, Jeune..."
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                         <div class="md:col-span-2 space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Adresse Résidentielle</label>
                            <textarea name="address" rows="2" placeholder="Commune, Quartier, Avenue, N°"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Family -->
                <div class="bg-white dark:bg-slate-900 p-10 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-4 mb-8">
                        <div class="w-12 h-12 bg-amber-50 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 rounded-2xl flex items-center justify-center">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h3 class="text-xl font-extrabold text-slate-900 dark:text-white">Entourage & Urgence</h3>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Nom du Père</label>
                            <input type="text" name="father_name" 
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Nom de la Mère</label>
                            <input type="text" name="mother_name"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Contact d'Urgence (Nom)</label>
                            <input type="text" name="emergency_contact"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Téléphone d'Urgence</label>
                            <input type="text" name="emergency_phone"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end pt-4">
                    <button type="submit" 
                        class="px-12 py-5 bg-indigo-600 text-white font-extrabold text-lg rounded-3xl shadow-xl shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0 transition-all flex items-center gap-3">
                        <i class="fas fa-save text-xl"></i>
                        Enregistrer le Membre
                    </button>
                </div>
            </div>

        </div>
    </form>
</div>

<script>
    document.getElementById('photo-input').onchange = function (evt) {
        const [file] = this.files;
        if (file) {
            const preview = document.getElementById('photo-preview');
            const placeholder = document.getElementById('photo-placeholder');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
        }
    }
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
