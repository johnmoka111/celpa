<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Outfit', sans-serif; }
    </style>
    <!-- Dynamic Settings -->
    <?php 
    $db_settings = Core\Database::getInstance()->query("SELECT * FROM settings WHERE setting_key IN ('site_theme', 'site_logo')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $isDark = ($db_settings['site_theme'] ?? 'light') === 'dark';
    ?>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
        if (<?php echo $isDark ? 'true' : 'false'; ?>) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 min-h-screen transition-colors duration-300">
