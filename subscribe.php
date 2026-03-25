<?php
require_once __DIR__ . '/init.php';

use Core\Helpers;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Here we would typically save to a newsletter table or use PHPMailer to notify admin
        // For now, redirect with success message
        header("Location: index.php?msg=subscribed");
        exit;
    } else {
        header("Location: index.php?error=invalid_email");
        exit;
    }
}
