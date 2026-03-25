<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;

header('Content-Type: application/json');

Auth::requireLogin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule = $_POST['matricule'] ?? '';
    $event_id = $_POST['event_id'] ?? 0;

    if (!$matricule || !$event_id) {
        echo json_encode(['success' => false, 'message' => 'Données incomplètes.']);
        exit;
    }

    // Find member by matricule
    $stmt = $db->prepare("SELECT id, full_name, photo FROM members WHERE matricule = ?");
    $stmt->execute([$matricule]);
    $member = $stmt->fetch();

    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Membre non reconnu.']);
        exit;
    }

    // Check if already scanned
    $stmt = $db->prepare("SELECT id FROM attendance WHERE event_id = ? AND member_id = ?");
    $stmt->execute([$event_id, $member['id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => $member['full_name'] . ' a déjà été pointé(e).', 'member' => $member]);
        exit;
    }

    // Record attendance
    try {
        $stmt = $db->prepare("INSERT INTO attendance (event_id, participant_type, member_id, recorded_by) VALUES (?, 'member', ?, ?)");
        $stmt->execute([$event_id, $member['id'], $_SESSION['user_id']]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Présence validée pour ' . $member['full_name'], 
            'member' => $member
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur technique.']);
    }
    exit;
}
