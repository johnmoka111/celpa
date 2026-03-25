<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireLogin();

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Basic Validation
    if (empty($fullName) || empty($email)) {
        $error = "Le nom et l'email sont obligatoires.";
    } else {
        try {
            $db->beginTransaction();
            
            // Check if email is already used by another user
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                $error = "Cette adresse email est déjà utilisée.";
            } else {
                // Photo Upload
                $photoPath = $_POST['current_photo'] ?? null;
                if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/../uploads/profiles/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    
                    $fileExt = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $fileName = 'user_' . $userId . '_' . time() . '.' . $fileExt;
                    $targetPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                        $photoPath = 'uploads/profiles/' . $fileName;
                        
                        // Delete old photo if it exists and is not default
                        if (!empty($_POST['current_photo']) && file_exists(__DIR__ . '/../' . $_POST['current_photo'])) {
                            // unlink(__DIR__ . '/../' . $_POST['current_photo']); // Keep for history or just overwrite
                        }
                    }
                }

                // Update Query
                $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, photo = ? WHERE id = ?";
                $params = [$fullName, $email, $phone, $photoPath, $userId];
                
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                
                // Password Change
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute([$hashedPassword, $userId]);
                }
                
                $db->commit();
                
                // Update Session
                $_SESSION['user_full_name'] = $fullName;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_photo'] = $photoPath;
                
                $success = "Profil mis à jour avec succès !";
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

// Fetch current user data
$stmt = $db->prepare("
    SELECT u.*, r.name as role_name 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$pageTitle = "Mon Profil";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="max-w-4xl mx-auto">
    <!-- Feedback Messages -->
    <?php if ($success): ?>
        <div class="mb-8 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-xl flex items-center shadow-sm animate-bounce-short">
            <i class="fas fa-check-circle mr-3"></i>
            <p class="font-bold"><?php echo $success; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="mb-8 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-xl flex items-center shadow-sm">
            <i class="fas fa-exclamation-circle mr-3"></i>
            <p class="font-bold"><?php echo $error; ?></p>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-[40px] shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden">
        <div class="p-10 border-b border-slate-50 dark:border-slate-900 bg-gradient-to-r from-slate-50 to-white dark:from-slate-800 dark:to-slate-900">
            <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white">Paramètres du Profil</h2>
            <p class="text-slate-500 dark:text-slate-400 mt-1 font-medium">Gérez vos informations personnelles et votre sécurité.</p>
        </div>

        <form action="profile.php" method="POST" enctype="multipart/form-data" class="p-10">
            <input type="hidden" name="current_photo" value="<?php echo $user['photo']; ?>">
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
                <!-- Left: Photo Upload -->
                <div class="flex flex-col items-center">
                    <div class="relative group">
                        <div class="w-48 h-48 rounded-[48px] overflow-hidden bg-slate-100 dark:bg-slate-800 ring-8 ring-slate-50 dark:ring-slate-800/50 shadow-inner mb-6 transition-all group-hover:ring-indigo-50 dark:group-hover:ring-indigo-900/20">
                            <?php if ($user['photo']): ?>
                                <img id="photo-preview" src="<?php echo SITE_URL . '/' . $user['photo']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <div id="photo-placeholder" class="w-full h-full flex items-center justify-center text-slate-300 dark:text-slate-700">
                                    <i class="fas fa-user text-6xl"></i>
                                </div>
                                <img id="photo-preview" src="#" class="w-full h-full object-cover hidden">
                            <?php endif; ?>
                        </div>
                        <label for="photo-input" class="absolute bottom-4 right-4 w-12 h-12 bg-indigo-600 text-white rounded-2xl flex items-center justify-center shadow-lg cursor-pointer hover:bg-indigo-700 transition-all transform hover:scale-110 active:scale-95">
                            <i class="fas fa-camera"></i>
                            <input type="file" name="photo" id="photo-input" class="hidden" accept="image/*">
                        </label>
                    </div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest text-center px-4">JPG, PNG ou WebP. Max 2Mo.</p>
                    
                    <div class="mt-10 w-full p-6 bg-slate-50 dark:bg-slate-800/50 rounded-3xl border border-dashed border-slate-200 dark:border-slate-700">
                        <div class="flex items-center gap-3 mb-2">
                            <i class="fas fa-shield-alt text-indigo-500"></i>
                            <span class="text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase">Rôle Système</span>
                        </div>
                        <p class="text-lg font-bold text-slate-900 dark:text-white"><?php echo Helpers::e($user['role_name']); ?></p>
                        <p class="text-xs text-slate-400 mt-1 italic">Votre rôle est géré par l'administration.</p>
                    </div>
                </div>

                <!-- Right: Form Fields -->
                <div class="lg:col-span-2 space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-300 ml-1">Nom Complet</label>
                            <input type="text" name="full_name" value="<?php echo Helpers::e($user['full_name']); ?>" required
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-300 ml-1">Adresse Email</label>
                            <input type="email" name="email" value="<?php echo Helpers::e($user['email']); ?>" required
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-300 ml-1">Téléphone</label>
                            <input type="text" name="phone" value="<?php echo Helpers::e($user['phone']); ?>"
                                class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                        </div>
                    </div>

                    <div class="h-px bg-slate-100 dark:bg-slate-800 my-4"></div>

                    <div class="space-y-4">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Changer le mot de passe</h3>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-700 dark:text-slate-300 ml-1">Nouveau mot de passe</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-lock"></i>
                                </div>
                                <input type="password" name="password" placeholder="Laissez vide pour ne pas changer"
                                    class="w-full pl-14 pr-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900/20 focus:border-indigo-600 transition-all">
                            </div>
                        </div>
                    </div>

                    <div class="pt-6">
                        <button type="submit" 
                            class="px-10 py-4 bg-indigo-600 text-white font-extrabold rounded-2xl shadow-lg shadow-indigo-200 dark:shadow-none hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0 transition-all flex items-center gap-3">
                            <i class="fas fa-save"></i>
                            Enregistrer les modifications
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // Photo Preview Logic
    document.getElementById('photo-input').onchange = function (evt) {
        const [file] = this.files;
        if (file) {
            const preview = document.getElementById('photo-preview');
            const placeholder = document.getElementById('photo-placeholder');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            if(placeholder) placeholder.classList.add('hidden');
        }
    }
</script>

<style>
@keyframes bounce-short {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-5px); }
}
.animate-bounce-short {
    animation: bounce-short 0.5s ease-in-out 1;
}
</style>

<?php 
// Close layout tags
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
