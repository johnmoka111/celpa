<?php
/**
 * CELPA-J Digital Hub — Script de Migration
 * 
 * Ce script applique toutes les mises à jour de schéma à la base de données existante.
 * Exécutez ce fichier UNE SEULE FOIS via: http://localhost/Celpa/migrate.php
 * Supprimez-le ensuite pour des raisons de sécurité.
 */

require_once __DIR__ . '/init.php';
use Core\Database;

$db = Database::getInstance();

$migrations = [];
$errors = [];

function runSQL($db, $label, $sql) {
    global $migrations, $errors;
    try {
        $db->exec($sql);
        $migrations[] = "✅ $label";
    } catch (\PDOException $e) {
        // Ignore 'duplicate column' errors (1060) - already runs in re-runs
        if ($e->getCode() == '42S21' || strpos($e->getMessage(), 'Duplicate column') !== false || strpos($e->getMessage(), '1060') !== false) {
            $migrations[] = "ℹ️ $label (déjà effectué)";
        } else {
            $errors[] = "❌ $label — " . $e->getMessage();
        }
    }
}

// ── 1. Requisitions: Add approval tracking columns ──
runSQL($db, "requisitions.approved_by",
    "ALTER TABLE `requisitions` ADD COLUMN `approved_by` int(11) DEFAULT NULL");

runSQL($db, "requisitions.approved_at",
    "ALTER TABLE `requisitions` ADD COLUMN `approved_at` timestamp NULL DEFAULT NULL");

runSQL($db, "requisitions.paid_by",
    "ALTER TABLE `requisitions` ADD COLUMN `paid_by` int(11) DEFAULT NULL");

runSQL($db, "requisitions.paid_at",
    "ALTER TABLE `requisitions` ADD COLUMN `paid_at` timestamp NULL DEFAULT NULL");

// ── 2. Requisitions: Add foreign keys (may fail if already exists) ──
runSQL($db, "requisitions FK: approved_by → users",
    "ALTER TABLE `requisitions` ADD CONSTRAINT `fk_req_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL");

runSQL($db, "requisitions FK: paid_by → users",
    "ALTER TABLE `requisitions` ADD CONSTRAINT `fk_req_paid_by` FOREIGN KEY (`paid_by`) REFERENCES `users`(`id`) ON DELETE SET NULL");

// ── 3. Settings: Ensure all required keys exist ──
$settingDefaults = [
    'site_name'                => 'CELPA-J Digital Hub',
    'site_logo'                => 'logo.png',
    'site_theme'               => 'light',
    'contact_email'            => 'contact@celpaj.org',
    'currency_default'         => 'CDF',
    'current_exchange_rate'    => '2800',
    'allow_public_registration'=> '0',
    'card_theme_color'         => 'indigo',
    'card_style'               => 'luxury',
    'tinymce_api_key'          => '',
];

foreach ($settingDefaults as $key => $value) {
    runSQL($db, "settings: upsert '$key'",
        "INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES ('$key', '$value')");
}

// ── 4. Users: Ensure last_login column exists ──
runSQL($db, "users.last_login",
    "ALTER TABLE `users` ADD COLUMN `last_login` datetime DEFAULT NULL");

// ── 5. Posts: Ensure shares counter column exists ──
runSQL($db, "posts.shares",
    "ALTER TABLE `posts` ADD COLUMN `shares` int(11) NOT NULL DEFAULT 0");

// ── 6. Create uploads directory structure ──
$dirs = [
    __DIR__ . '/uploads',
    __DIR__ . '/uploads/profiles',
    __DIR__ . '/uploads/members',
    __DIR__ . '/uploads/posts',
    __DIR__ . '/uploads/contributions',
    __DIR__ . '/assets/img',
];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
        $migrations[] = "📁 Dossier créé : " . str_replace(__DIR__, '', $dir);
    } else {
        $migrations[] = "ℹ️ Dossier existant : " . str_replace(__DIR__, '', $dir);
    }
    // Create .htaccess to prevent direct PHP execution in uploads
    $htaccessFile = $dir . '/.htaccess';
    if ($dir !== __DIR__ . '/assets/img' && !file_exists($htaccessFile)) {
        file_put_contents($htaccessFile, "php_flag engine off\n");
        $migrations[] = "🔒 .htaccess sécuritaire créé dans " . str_replace(__DIR__, '', $dir);
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migration - CELPA-J Digital Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-8">
    <div class="w-full max-w-2xl">
        <div class="text-center mb-12">
            <div class="w-24 h-24 bg-indigo-600 rounded-[32px] flex items-center justify-center mx-auto mb-6 shadow-2xl shadow-indigo-500/30">
                <i class="fas fa-database text-4xl"></i>
            </div>
            <h1 class="text-4xl font-black tracking-tight">CELPA-J Migration</h1>
            <p class="text-slate-400 font-medium mt-2">Mise à jour du schéma de base de données</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-900/30 border border-red-500/30 rounded-3xl p-6 mb-6">
            <h2 class="text-red-400 font-black text-sm uppercase tracking-widest mb-4 flex items-center gap-2"><i class="fas fa-times-circle"></i> Erreurs (<?php echo count($errors); ?>)</h2>
            <ul class="space-y-2">
                <?php foreach ($errors as $e): ?>
                    <li class="text-sm text-red-300 font-mono"><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="bg-white/5 border border-white/10 rounded-3xl p-6 mb-10">
            <h2 class="text-emerald-400 font-black text-sm uppercase tracking-widest mb-6 flex items-center gap-2">
                <i class="fas fa-check-circle"></i> Opérations effectuées (<?php echo count($migrations); ?>)
            </h2>
            <ul class="space-y-2 max-h-96 overflow-y-auto pr-2">
                <?php foreach ($migrations as $m): ?>
                    <li class="text-sm font-mono text-slate-300 py-1 border-b border-white/5 last:border-0"><?php echo htmlspecialchars($m); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="bg-amber-900/20 border border-amber-500/30 rounded-3xl p-6 mb-8">
            <p class="text-amber-300 font-bold text-sm flex items-start gap-3">
                <i class="fas fa-exclamation-triangle mt-0.5 shrink-0"></i>
                <span>Migration terminée. <strong>Supprimez ce fichier</strong> (<code class="bg-black/30 px-2 py-0.5 rounded">migrate.php</code>) de votre serveur pour des raisons de sécurité.</span>
            </p>
        </div>

        <div class="flex gap-4">
            <a href="<?php echo SITE_URL; ?>/setup_agents.php" 
               class="flex-1 py-4 bg-purple-600 text-white font-black rounded-2xl text-center hover:bg-purple-700 transition-all">
                <i class="fas fa-user-cog mr-2"></i> Créer les comptes agents
            </a>
            <a href="<?php echo SITE_URL; ?>/login.php" 
               class="flex-1 py-4 bg-indigo-600 text-white font-black rounded-2xl text-center hover:bg-indigo-700 transition-all">
                <i class="fas fa-sign-in-alt mr-2"></i> Aller à la connexion
            </a>
        </div>
    </div>
</body>
</html>
