<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getInstance();
    $postId = $_POST['post_id'];
    $type = $_POST['type']; // like or comment
    $name = $_POST['identity_name'] ?? 'Anonyme';
    $email = $_POST['identity_email'] ?? '';
    $content = $_POST['content'] ?? null;

    if (!$postId || !$type) {
        header("Location: index.php");
        exit;
    }

    try {
        $stmt = $db->prepare("INSERT INTO interactions (post_id, user_type, identity_email, identity_name, type, content) VALUES (?, 'guest', ?, ?, ?, ?)");
        $stmt->execute([$postId, $email, $name, $type, $content]);

        // Redirect back to post
        $stmtSlug = $db->prepare("SELECT slug FROM posts WHERE id = ?");
        $stmtSlug->execute([$postId]);
        $slug = $stmtSlug->fetchColumn();

        header("Location: post_view.php?slug=" . $slug . "&status=success");
        exit;
    } catch (Exception $e) {
        header("Location: index.php?error=" . urlencode($e->getMessage()));
        exit;
    }
}
