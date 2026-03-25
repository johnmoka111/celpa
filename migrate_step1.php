<?php
/**
 * MIGRATION ÉTAPE 1 — source_module dans transactions
 * À exécuter UNE SEULE FOIS via : http://localhost/Celpa/migrate_step1.php
 * Supprimer ce fichier après exécution.
 */
require_once __DIR__ . '/init.php';
use Core\Database;

$db = Database::getInstance();
$log = [];

function run($db, $sql, &$log, $label) {
    try {
        $db->exec($sql);
        $log[] = ['ok', $label];
    } catch (Exception $e) {
        if (str_contains($e->getMessage(), 'Duplicate column') || str_contains($e->getMessage(), 'already exists')) {
            $log[] = ['skip', $label . ' (déjà existant, ignoré)'];
        } else {
            $log[] = ['err', $label . ' — ' . $e->getMessage()];
        }
    }
}

// 1. Ajouter source_module dans transactions
run($db, "
    ALTER TABLE transactions
    ADD COLUMN source_module ENUM('manual_entry','cosej','online_payment','choir') NOT NULL DEFAULT 'manual_entry'
    AFTER description
", $log, "transactions.source_module");

// 2. Ajouter index pour filtrage rapide par source
run($db, "
    ALTER TABLE transactions ADD INDEX idx_source_module (source_module)
", $log, "INDEX idx_source_module");

// 3. Table online_payments (préparation étape future)
run($db, "
    CREATE TABLE IF NOT EXISTS online_payments (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        user_id         INT NULL,
        phone_number    VARCHAR(20) NOT NULL,
        network         ENUM('airtel','orange','africell','mpesa') NOT NULL,
        amount          DECIMAL(12,2) NOT NULL,
        currency        VARCHAR(5) NOT NULL DEFAULT 'USD',
        transaction_id  VARCHAR(100) NULL,
        status          ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
        payment_type    ENUM('don','cotisation','activite','cosej') NOT NULL DEFAULT 'don',
        reference_note  TEXT NULL,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at      TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_status (status),
        INDEX idx_phone (phone_number)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
", $log, "TABLE online_payments créée");

// 4. Table payment_settings (configurée par super admin)
run($db, "
    CREATE TABLE IF NOT EXISTS payment_settings (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        receiver_phone   VARCHAR(20) NOT NULL DEFAULT '',
        receiver_network VARCHAR(30) NOT NULL DEFAULT '',
        api_public_key   TEXT NULL,
        api_secret_key   TEXT NULL,
        pawapay_env      ENUM('sandbox','production') NOT NULL DEFAULT 'sandbox',
        is_active        TINYINT(1) NOT NULL DEFAULT 0,
        updated_at       TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
", $log, "TABLE payment_settings créée");

// Seed une ligne vide dans payment_settings si absente
run($db, "
    INSERT IGNORE INTO payment_settings (id, receiver_phone, receiver_network, is_active) VALUES (1, '', '', 0)
", $log, "Seed payment_settings row");

// 5. Table loan_requests (COSE-J prêts — étape 2)
run($db, "
    CREATE TABLE IF NOT EXISTS loan_requests (
        id                   INT AUTO_INCREMENT PRIMARY KEY,
        user_id              INT NOT NULL,
        amount_requested     DECIMAL(12,2) NOT NULL,
        currency_id          INT NOT NULL DEFAULT 1,
        project_domain       VARCHAR(255) NOT NULL,
        project_description  TEXT NULL,
        document_path        VARCHAR(500) NULL,
        analysis_status      ENUM('pending','reviewed','approved','rejected') NOT NULL DEFAULT 'pending',
        reviewed_by          INT NULL COMMENT 'secrétaire',
        reviewed_at          TIMESTAMP NULL,
        validated_by_manager INT NULL COMMENT 'trésorier/gestionnaire',
        validated_at         TIMESTAMP NULL,
        approved_by_admin    INT NULL COMMENT 'super_admin',
        approved_at          TIMESTAMP NULL,
        rejection_reason     TEXT NULL,
        official_message     TEXT NULL COMMENT 'Message automatique publié à la validation',
        created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES members(id) ON DELETE CASCADE,
        INDEX idx_status (analysis_status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
", $log, "TABLE loan_requests créée");

// 6. Agrandir upload dir pour documents
$dirs = [
    __DIR__ . '/uploads/loan_docs',
    __DIR__ . '/uploads/payments',
];
foreach ($dirs as $d) {
    if (!is_dir($d)) {
        mkdir($d, 0755, true);
        file_put_contents($d . '/.htaccess', "Options -Indexes\n<FilesMatch '\\.php$'>\nDeny from all\n</FilesMatch>");
        $log[] = ['ok', "Dossier créé : " . basename($d)];
    } else {
        $log[] = ['skip', "Dossier déjà existant : " . basename($d)];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Migration Étape 1 — CELPA-J</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 2rem; }
        .card { background: #1e293b; border-radius: 1.5rem; padding: 2rem; max-width: 700px; margin: 2rem auto; }
        h1 { font-size: 1.5rem; font-weight: 900; color: #a5b4fc; margin-bottom: 1.5rem; }
        .entry { display: flex; align-items: flex-start; gap: 1rem; padding: 0.75rem; border-radius: 0.75rem; margin-bottom: 0.5rem; font-size: 0.875rem; }
        .entry.ok   { background: #064e3b; color: #6ee7b7; }
        .entry.skip { background: #1c1917; color: #78716c; }
        .entry.err  { background: #450a0a; color: #fca5a5; }
        .badge { font-weight: 900; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.1em; padding: 0.2rem 0.5rem; border-radius: 0.375rem; white-space: nowrap; }
        .ok .badge   { background: #065f46; }
        .skip .badge { background: #292524; }
        .err .badge  { background: #7f1d1d; }
        .warn { margin-top: 2rem; padding: 1rem 1.5rem; background: #422006; border-radius: 1rem; color: #fcd34d; font-size: 0.8rem; font-weight: 700; }
    </style>
</head>
<body>
<div class="card">
    <h1>🛠️ Migration Étape 1 terminée</h1>
    <?php foreach($log as [$status, $msg]): ?>
    <div class="entry <?php echo $status; ?>">
        <span class="badge"><?php echo strtoupper($status); ?></span>
        <span><?php echo htmlspecialchars($msg); ?></span>
    </div>
    <?php endforeach; ?>
    <div class="warn">
        ⚠️ Supprime ce fichier du serveur après exécution :<br>
        <code>c:\xampp\htdocs\Celpa\migrate_step1.php</code>
    </div>
</div>
</body>
</html>
