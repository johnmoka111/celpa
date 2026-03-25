<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'communication']);

$db = Database::getInstance();
$postId = $_GET['id'] ?? null;
$post = null;

if ($postId) {
    $stmt = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) {
        header("Location: posts.php");
        exit;
    }
}

// Fetch TinyMCE API Key — DB value first, fallback to hardcoded key
$apiKey = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'tinymce_api_key'")->fetchColumn();
if (empty($apiKey)) {
    $apiKey = '12wl5n1tvwwf39mualxml5x8w0n39m40uys2egu2jwue86mo';
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $slug = Helpers::slugify($title);
    $content = $_POST['content'];
    $type = $_POST['type'];
    $status = $_POST['status'];
    $author_id = $_SESSION['user_id'];
    
    // Check if slug exists (if title changed)
    if ($postId) {
        $check = $db->prepare("SELECT id FROM posts WHERE slug = ? AND id != ?");
        $check->execute([$slug, $postId]);
    } else {
        $check = $db->prepare("SELECT id FROM posts WHERE slug = ?");
        $check->execute([$slug]);
    }
    
    if ($check->rowCount() > 0) {
        $slug .= '-' . rand(100, 999);
    }

    $featured_image = $post['featured_image'] ?? null;
    if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === 0) {
        $upload_dir = __DIR__ . '/../uploads/posts/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION);
        $filename = 'post_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_dir . $filename)) {
            $featured_image = 'uploads/posts/' . $filename;
        }
    }

    if ($postId) {
        $stmt = $db->prepare("UPDATE posts SET title = ?, slug = ?, content = ?, featured_image = ?, type = ?, status = ?, published_at = ? WHERE id = ?");
        $pub_at = ($status === 'published' && !$post['published_at']) ? date('Y-m-d H:i:s') : $post['published_at'];
        $stmt->execute([$title, $slug, $content, $featured_image, $type, $status, $pub_at, $postId]);
        Auth::logActivity($author_id, "Modification du post : $title", 'comms');
    } else {
        $stmt = $db->prepare("INSERT INTO posts (title, slug, content, featured_image, type, status, author_id, views, published_at) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)");
        $pub_at = ($status === 'published') ? date('Y-m-d H:i:s') : null;
        $stmt->execute([$title, $slug, $content, $featured_image, $type, $status, $author_id, $pub_at]);
        Auth::logActivity($author_id, "Création d'un nouveau post : $title", 'comms');
    }

    header("Location: posts.php?msg=" . ($postId ? 'updated' : 'added'));
    exit;
}

$pageTitle = ($postId ? "Modifier" : "Créer") . " une Publication";
include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="max-w-6xl mx-auto space-y-10">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-6">
            <a href="posts.php" class="w-14 h-14 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl flex items-center justify-center text-slate-400 hover:text-indigo-600 shadow-sm transition-all">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-3xl font-black text-slate-900 dark:text-white tracking-tight"><?php echo $pageTitle; ?></h1>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">Éditeur de contenu riche (TinyMCE)</p>
            </div>
        </div>
    </div>

    <form action="" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-10">
        <!-- Main Editor Section -->
        <div class="lg:col-span-2 space-y-8">
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm space-y-6">
                <!-- Title -->
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Titre de la publication</label>
                    <input type="text" name="title" required value="<?php echo Helpers::e($post['title'] ?? ''); ?>" placeholder="Entrez un titre percutant..."
                        class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 dark:focus:ring-indigo-900 transition-all outline-none text-xl">
                </div>

                <!-- TinyMCE Editor -->
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Contenu de l'article</label>
                    <textarea name="content" id="editor"><?php echo $post['content'] ?? ''; ?></textarea>
                </div>
            </div>
        </div>

        <!-- Sidebar Options -->
        <div class="space-y-8">
            <!-- Publishing Box -->
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm space-y-6">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Publication</h3>
                
                <div class="space-y-4">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Type de contenu</label>
                        <select name="type" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-xl font-bold text-slate-900 dark:text-white outline-none">
                            <option value="news" <?php echo ($post['type'] ?? '') === 'news' ? 'selected' : ''; ?>>Actualité / Blog</option>
                            <option value="program" <?php echo ($post['type'] ?? '') === 'program' ? 'selected' : ''; ?>>Programme / Événement</option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Statut</label>
                        <select name="status" class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-xl font-bold text-slate-900 dark:text-white outline-none">
                            <option value="draft" <?php echo ($post['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Brouillon</option>
                            <option value="published" <?php echo ($post['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Publier immédiatement</option>
                            <option value="archived" <?php echo ($post['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archiver</option>
                        </select>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-50 dark:border-slate-800">
                    <button type="submit" class="w-full py-4 bg-indigo-600 text-white font-black rounded-2xl shadow-xl shadow-indigo-100 dark:shadow-none hover:bg-indigo-700 hover:scale-[1.02] transition-all">
                        <i class="fas fa-paper-plane mr-2"></i> Enregistrer
                    </button>
                </div>
            </div>

            <!-- Featured Image Box -->
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[40px] border border-slate-100 dark:border-slate-800 shadow-sm space-y-6">
                <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Image à la une</h3>
                
                <div class="space-y-4">
                    <div id="image-preview" class="w-full aspect-video rounded-3xl bg-slate-50 dark:bg-slate-800 border-2 border-dashed border-slate-200 dark:border-slate-700 flex items-center justify-center overflow-hidden">
                        <?php if ($post['featured_image']): ?>
                            <img src="<?php echo SITE_URL; ?>/<?php echo $post['featured_image']; ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="text-center text-slate-300">
                                <i class="fas fa-cloud-upload-alt text-3xl mb-2"></i>
                                <p class="text-[10px] font-bold uppercase tracking-widest">Aperçu de l'image</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <label class="block">
                        <span class="sr-only">Choisir une image</span>
                        <input type="file" name="featured_image" onchange="previewFile()" id="img-input" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-indigo-50 file:text-indigo-600 hover:file:bg-indigo-100 transition-all cursor-pointer">
                    </label>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- TinyMCE Initialization -->
<script src="https://cdn.tiny.cloud/1/<?php echo $apiKey; ?>/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    tinymce.init({
        selector: '#editor',
        height: 600,
        plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table wordcount',
        toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
        skin: document.documentElement.classList.contains('dark') ? 'oxide-dark' : 'oxide',
        content_css: document.documentElement.classList.contains('dark') ? 'dark' : 'default',
        branding: false,
        promotion: false,
        menubar: 'file edit view insert format tools table help',
        image_advtab: true,
        relative_urls: false,
        remove_script_host: false
    });

    function previewFile() {
        const preview = document.querySelector('#image-preview');
        const file = document.querySelector('#img-input').files[0];
        const reader = new FileReader();

        reader.addEventListener("load", function () {
            preview.innerHTML = `<img src="${reader.result}" class="w-full h-full object-cover">`;
        }, false);

        if (file) {
            reader.readAsDataURL(file);
        }
    }
</script>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
