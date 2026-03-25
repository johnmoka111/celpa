<?php
require_once __DIR__ . '/init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

if (Auth::isLoggedIn()) {
    Helpers::redirect('/admin/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.*, r.slug as role_slug 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.email = ? AND u.status = 'active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            Auth::login($user);
            // Chaque rôle a son propre dashboard dédié
            $roleRedirects = [
                'secretaire'    => '/admin/dashboard_secretaire.php',
                'communication' => '/admin/dashboard_communication.php',
                'protocole'     => '/admin/dashboard_protocole.php',
                'caissier'      => '/admin/dashboard_caissier.php',
                'tresorier'     => '/admin/dashboard_tresorier.php',
                'logistique'    => '/admin/dashboard_logistique.php',
            ];
            $dest = $roleRedirects[$user['role_slug']] ?? '/admin/dashboard.php';
            Helpers::redirect($dest);
        } else {
            $error = "Identifiants incorrects ou compte désactivé.";
        }
    }
}

$pageTitle = "Connexion";
include __DIR__ . '/templates/header.php';
?>

<div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-indigo-600 via-purple-700 to-pink-600">
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden transition-all duration-300 hover:shadow-purple-500/20">
        <div class="p-8">
            <div class="text-center mb-10">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-indigo-50 text-indigo-600 rounded-2xl mb-4 shadow-inner ring-4 ring-indigo-50/50">
                    <i class="fas fa-church text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight"><?php echo SITE_NAME; ?></h1>
                <p class="text-slate-500 mt-2 font-medium">Département de la Jeunesse</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 text-red-700 rounded-r-xl flex items-center shadow-sm animate-shake">
                    <i class="fas fa-exclamation-circle mr-3"></i>
                    <p class="text-sm font-semibold"><?php echo $error; ?></p>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="space-y-6">
                <div>
                    <label for="email" class="block text-sm font-bold text-slate-700 mb-2 ml-1">Adresse Email</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <input type="email" name="email" id="email" required 
                            class="block w-full pl-11 pr-4 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl text-slate-900 font-medium placeholder-slate-400 focus:outline-none focus:ring-4 focus:ring-indigo-100 focus:border-indigo-600 transition-all duration-200"
                            placeholder="votre@email.com">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-bold text-slate-700 mb-2 ml-1">Mot de passe</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                            <i class="fas fa-lock"></i>
                        </div>
                        <input type="password" name="password" id="password" required 
                            class="block w-full pl-11 pr-4 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl text-slate-900 font-medium placeholder-slate-400 focus:outline-none focus:ring-4 focus:ring-indigo-100 focus:border-indigo-600 transition-all duration-200"
                            placeholder="••••••••">
                    </div>
                </div>

                <div class="flex items-center justify-between ml-1">
                    <label class="flex items-center cursor-pointer group">
                        <input type="checkbox" class="w-5 h-5 rounded-lg border-2 border-slate-200 text-indigo-600 focus:ring-indigo-500 transition-all cursor-pointer">
                        <span class="ml-3 text-sm font-semibold text-slate-600 group-hover:text-indigo-600 transition-colors">Se souvenir de moi</span>
                    </label>
                    <a href="#" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 transition-colors">Oublié ?</a>
                </div>

                <button type="submit" 
                    class="w-full flex justify-center items-center py-4 px-6 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white text-lg font-bold rounded-2xl shadow-lg shadow-indigo-200 focus:outline-none focus:ring-4 focus:ring-indigo-300 transform active:scale-[0.98] transition-all duration-200">
                    <span class="mr-2">Se connecter</span>
                    <i class="fas fa-arrow-right text-sm"></i>
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-slate-100 text-center">
                <p class="text-slate-500 font-medium">Vous n'avez pas de compte ?</p>
                <a href="#" class="inline-block mt-2 font-bold text-indigo-600 hover:text-indigo-800 transition-colors">Contactez l'administrateur</a>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}
.animate-shake {
    animation: shake 0.4s ease-in-out 0s 2 alternate;
}
</style>

<?php include __DIR__ . '/templates/footer.php'; ?>
