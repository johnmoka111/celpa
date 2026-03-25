<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole('super_admin');

$db = Database::getInstance();
$success = '';
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['settings'])) {
        foreach ($_POST['settings'] as $key => $value) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $value, $value]);
        }
    }

    // Handle Logo Upload
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../assets/img/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = 'logo_main.' . pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['site_logo']['tmp_name'], $uploadDir . $fileName)) {
            $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'site_logo'")->execute(['assets/img/' . $fileName]);
        }
    }

    // Handle Card Background Upload
    if (isset($_FILES['card_bg_image']) && $_FILES['card_bg_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../assets/img/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = 'card_bg.' . pathinfo($_FILES['card_bg_image']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['card_bg_image']['tmp_name'], $uploadDir . $fileName)) {
            $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'card_bg_image'")->execute(['assets/img/' . $fileName]);
        }
    }

    $success = "Paramètres système mis à jour avec succès !";
    Auth::logActivity($_SESSION['user_id'], 'Updated system settings', 'core');
}

// Fetch all settings
$settingsData = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = "Paramètres Système";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="max-w-6xl mx-auto space-y-10">
    <!-- Feedback Messages -->
    <?php if ($success): ?>
        <div class="p-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 rounded-2xl flex items-center shadow-sm">
            <i class="fas fa-check-circle text-2xl mr-4"></i>
            <p class="font-extrabold text-lg"><?php echo $success; ?></p>
        </div>
    <?php endif; ?>

    <form action="settings.php" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-10 pb-20">
        
        <!-- Left: Branding & General -->
        <div class="lg:col-span-2 space-y-10">
            <div class="bg-white dark:bg-slate-900 p-8 md:p-10 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-4 mb-10">
                    <div class="w-12 h-12 bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-globe"></i>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white">Identité & Apparence</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="md:col-span-2 space-y-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Thème du Système</label>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="cursor-pointer group">
                                <input type="radio" name="settings[site_theme]" value="light" class="hidden peer" <?php echo ($settingsData['site_theme'] ?? 'light') === 'light' ? 'checked' : ''; ?>>
                                <div class="p-4 bg-slate-50 dark:bg-slate-800 border-2 border-transparent peer-checked:border-indigo-600 rounded-2xl flex items-center gap-3 font-bold text-slate-600 dark:text-slate-300">
                                    <i class="fas fa-sun text-amber-500"></i> Clair
                                </div>
                            </label>
                            <label class="cursor-pointer group">
                                <input type="radio" name="settings[site_theme]" value="dark" class="hidden peer" <?php echo ($settingsData['site_theme'] ?? '') === 'dark' ? 'checked' : ''; ?>>
                                <div class="p-4 bg-slate-50 dark:bg-slate-800 border-2 border-transparent peer-checked:border-indigo-600 rounded-2xl flex items-center gap-3 font-bold text-slate-600 dark:text-slate-300">
                                    <i class="fas fa-moon text-indigo-400"></i> Sombre
                                </div>
                            </label>
                        </div>
                    </div>
                    <div class="md:col-span-2 space-y-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Nom de l'Organisation</label>
                        <input type="text" name="settings[site_name]" value="<?php echo Helpers::e($settingsData['site_name'] ?? ''); ?>"
                            class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 transition-all">
                    </div>
                </div>
            </div>

            <!-- Card Design Settings -->
            <div class="bg-white dark:bg-slate-900 p-10 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-4 mb-10">
                    <div class="w-12 h-12 bg-amber-50 dark:bg-amber-900/30 text-amber-600 rounded-2xl flex items-center justify-center">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white">Design de la Carte de Membre</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 focus-within:">
                    <div class="space-y-4 md:col-span-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Couleur du Thème de Carte</label>
                        <div class="flex flex-wrap gap-4">
                            <?php 
                            $colors = ['indigo' => '#4f46e5', 'emerald' => '#10b981', 'rose' => '#f43f5e', 'amber' => '#f59e0b', 'slate' => '#475569'];
                            foreach($colors as $name => $hex): 
                            ?>
                            <label class="cursor-pointer relative group">
                                <input type="radio" name="settings[card_theme_color]" value="<?php echo $name; ?>" class="hidden peer" <?php echo ($settingsData['card_theme_color'] ?? 'indigo') === $name ? 'checked' : ''; ?>>
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center border-4 border-transparent peer-checked:border-white shadow-lg transition-all" style="background-color: <?php echo $hex; ?>;">
                                    <i class="fas fa-check text-white opacity-0 peer-checked:opacity-100"></i>
                                </div>
                                <span class="absolute top-full left-1/2 -translate-x-1/2 mt-1 text-[8px] font-black uppercase tracking-tighter opacity-0 group-hover:opacity-100"><?php echo $name; ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="space-y-4 md:col-span-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Fond d'arrière-plan de la Carte</label>
                        <div class="relative w-full aspect-video md:aspect-[3/1] bg-slate-50 dark:bg-slate-800 rounded-3xl overflow-hidden border-2 border-dashed border-slate-200 dark:border-slate-700">
                            <?php if(!empty($settingsData['card_bg_image'])): ?>
                                <img src="<?php echo SITE_URL.'/'.$settingsData['card_bg_image']; ?>" class="w-full h-full object-cover opacity-50">
                            <?php endif; ?>
                            <label class="absolute inset-0 flex flex-col items-center justify-center cursor-pointer hover:bg-black/5 transition-all">
                                <i class="fas fa-cloud-upload-alt text-2xl text-slate-400 mb-2"></i>
                                <span class="text-[10px] font-black uppercase text-slate-500">Choisir une image de fond</span>
                                <input type="file" name="card_bg_image" class="hidden" accept="image/*">
                            </label>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Style de la Carte</label>
                        <select name="settings[card_style]" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 transition-all">
                            <option value="luxury" <?php echo ($settingsData['card_style'] ?? '') === 'luxury' ? 'selected' : ''; ?>>Luxury (Sombre & Glow)</option>
                            <option value="classic" <?php echo ($settingsData['card_style'] ?? '') === 'classic' ? 'selected' : ''; ?>>Classic (Clair & Sobre)</option>
                            <option value="minimal" <?php echo ($settingsData['card_style'] ?? '') === 'minimal' ? 'selected' : ''; ?>>Minimaliste</option>
                        </select>
                    </div>

                    <!-- TinyMCE Key -->
                    <div class="space-y-2">
                        <label class="text-sm font-bold text-slate-700 dark:text-slate-400 ml-1">Clé API TinyMCE</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-6 flex items-center pointer-events-none text-slate-400"><i class="fas fa-key"></i></div>
                            <input type="text" name="settings[tinymce_api_key]" value="<?php echo Helpers::e($settingsData['tinymce_api_key'] ?? ''); ?>"
                                placeholder="Collez votre clé TinyMCE ici"
                                class="w-full pl-14 pr-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-mono text-sm text-slate-700 dark:text-white focus:outline-none focus:ring-4 focus:ring-indigo-100 transition-all">
                        </div>
                        <p class="text-[10px] font-bold text-slate-400 ml-1">Obtenir une clé gratuite sur <a href="https://www.tiny.cloud" target="_blank" class="text-indigo-500 underline">tiny.cloud</a></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Sidebar Settings & Meta -->
        <div class="space-y-10">
            <!-- Logo Section -->
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 flex flex-col items-center">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-8">Logo du Système</h3>
                <div class="w-full aspect-square rounded-[40px] bg-slate-50 dark:bg-slate-800 border-4 border-white dark:border-slate-700 shadow-inner flex items-center justify-center overflow-hidden mb-6 relative group">
                    <?php if (!empty($settingsData['site_logo'])): ?>
                        <img id="logo-preview" src="<?php echo SITE_URL . '/' . $settingsData['site_logo']; ?>" class="w-full h-full object-contain p-8">
                    <?php else: ?>
                        <div id="logo-placeholder" class="text-slate-200 dark:text-slate-700 text-6xl">
                            <i class="fas fa-image"></i>
                        </div>
                        <img id="logo-preview" src="#" class="w-full h-full object-contain p-8 hidden">
                    <?php endif; ?>
                    
                    <label for="logo-input" class="absolute inset-0 bg-indigo-600/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-all cursor-pointer">
                        <span class="px-6 py-3 bg-white text-indigo-600 rounded-2xl font-black text-sm">Changer</span>
                        <input type="file" name="site_logo" id="logo-input" class="hidden" accept="image/*">
                    </label>
                </div>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-wider text-center">Fonds transparent conseillé (PNG)</p>
            </div>

            <!-- Features Toggle -->
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-8">Fonctionnalités</h3>
                <div class="space-y-4">
                    <label class="flex items-center justify-between p-4 bg-slate-50 dark:bg-slate-800 rounded-2xl cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-700 transition-all">
                        <span class="font-bold text-slate-700 dark:text-slate-300">Inscription Publique</span>
                        <div class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="settings[allow_public_registration]" value="0">
                            <input type="checkbox" name="settings[allow_public_registration]" value="1" class="sr-only peer" <?php echo ($settingsData['allow_public_registration'] ?? '') === '1' ? 'checked' : ''; ?>>
                            <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Save Float Button (Mobile/Desktop) -->
            <div class="sticky bottom-10">
                <button type="submit" class="w-full py-6 bg-indigo-600 text-white font-black text-xl rounded-[32px] shadow-2xl shadow-indigo-500/30 hover:bg-indigo-700 hover:-translate-y-2 active:translate-y-0 transition-all flex items-center justify-center gap-4">
                    <i class="fas fa-save"></i>
                    Sauvegarder tout
                </button>
            </div>
        </div>

    </form>
</div>

<script>
    document.getElementById('logo-input').onchange = function (evt) {
        const [file] = this.files;
        if (file) {
            const preview = document.getElementById('logo-preview');
            const placeholder = document.getElementById('logo-placeholder');
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
            if(placeholder) placeholder.classList.add('hidden');
        }
    }
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
