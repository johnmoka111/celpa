<?php
require_once __DIR__ . '/init.php';

use Core\Database;

/**
 * Script de configuration des comptes agents par défaut pour CELPA-J Digital Hub.
 * Ce script crée les utilisateurs correspondant aux différents rôles du système.
 * Le mot de passe par défaut pour tous les comptes créés est 'agent123'.
 */

$db = Database::getInstance();
$password_hash = password_hash('agent123', PASSWORD_BCRYPT);

$agents = [
    [
        'email' => 'admin@celpaj.org',
        'role_slug' => 'super_admin',
        'full_name' => 'Super Administrateur',
        'password' => password_hash('admin123', PASSWORD_BCRYPT) // Garde le mdp existant si déjà là
    ],
    [
        'email' => 'secretaire@celpaj.org',
        'role_slug' => 'secretaire',
        'full_name' => 'Secrétaire Général',
        'password' => $password_hash
    ],
    [
        'email' => 'tresorier@celpaj.org',
        'role_slug' => 'tresorier',
        'full_name' => 'Trésorier Hub',
        'password' => $password_hash
    ],
    [
        'email' => 'caissier@celpaj.org',
        'role_slug' => 'caissier',
        'full_name' => 'Caissier Principal',
        'password' => $password_hash
    ],
    [
        'email' => 'logistique@celpaj.org',
        'role_slug' => 'logistique',
        'full_name' => 'Responsable Logistique',
        'password' => $password_hash
    ],
    [
        'email' => 'comms@celpaj.org',
        'role_slug' => 'communication',
        'full_name' => 'Chargé de Communication',
        'password' => $password_hash
    ],
    [
        'email' => 'protocole@celpaj.org',
        'role_slug' => 'protocole',
        'full_name' => 'Chef de Protocole',
        'password' => $password_hash
    ]
];

echo "<h3>Initialisation des comptes agents...</h3>";
echo "<ul>";

foreach ($agents as $agent) {
    // Récupérer l'ID du rôle
    $stmt = $db->prepare("SELECT id FROM roles WHERE slug = ?");
    $stmt->execute([$agent['role_slug']]);
    $role = $stmt->fetch();
    
    if ($role) {
        $role_id = $role['id'];
        
        // Vérifier si l'utilisateur existe déjà
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$agent['email']]);
        
        if ($check->rowCount() == 0) {
            $insert = $db->prepare("INSERT INTO users (role_id, full_name, email, password, status) VALUES (?, ?, ?, ?, 'active')");
            $insert->execute([$role_id, $agent['full_name'], $agent['email'], $agent['password']]);
            echo "<li>✅ Compte créé : <b>{$agent['full_name']}</b> ({$agent['email']})</li>";
        } else {
            echo "<li>ℹ️ Le compte <b>{$agent['email']}</b> existe déjà.</li>";
        }
    } else {
        echo "<li>❌ Erreur : rôle '{$agent['role_slug']}' introuvable.</li>";
    }
}

echo "</ul>";
echo "<p><b>Note :</b> Le mot de passe par défaut est 'agent123' (sauf pour l'admin qui reste 'admin123').</p>";
echo "<a href='login.php'>Aller à la page de connexion</a>";
