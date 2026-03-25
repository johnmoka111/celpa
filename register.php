<?php
require_once __DIR__ . '/init.php';

use Core\Database;
use Core\Helpers;

$db = Database::getInstance();
$success = '';
$error = '';

// Check if public registration is allowed
$allowPublic = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'allow_public_registration'")->fetchColumn();
if ($allowPublic === '0') {
    $error = "Les inscriptions publiques sont actuellement fermées. Veuillez contacter le bureau.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $fullName = $_POST['full_name'] ?? '';
    $gender = $_POST['gender'] ?? 'M';
    $dob = $_POST['dob'] ?? null;
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $address = $_POST['address'] ?? '';
    
    if (empty($fullName) || empty($phone)) {
        $error = "Veuillez remplir les champs obligatoires.";
    } else {
        try {
            // Generate unique Matricule
            $year = date('Y');
            $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $matricule = "CLP-" . $year . "-" . $random;

            // Simple check
            $stmt = $db->prepare("SELECT id FROM members WHERE matricule = ?");
            $stmt->execute([$matricule]);
            if ($stmt->fetch()) {
                 $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
                 $matricule = "CLP-" . $year . "-" . $random;
            }

            // Photo Upload (Optional for public)
            $photoPath = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/members/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                $fileExt = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $fileName = 'pub_' . time() . '_' . mt_rand(100, 999) . '.' . $fileExt;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName)) {
                    $photoPath = 'uploads/members/' . $fileName;
                }
            }

            $sql = "INSERT INTO members (matricule, full_name, photo, gender, dob, address, phone, email, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$matricule, $fullName, $photoPath, $gender, $dob, $address, $phone, $email]);

            $success = "Inscription réussie ! Votre demande est en attente de vérification par le bureau.";
        } catch (Exception $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

$pageTitle = "Rejoindre le Hub";
include __DIR__ . '/templates/header.php';
include __DIR__ . '/templates/public_nav.php';
?>

<div class="bg-slate-50 dark:bg-slate-950 pb-32">
    <div class="container mx-auto px-6 py-20">
        <div class="max-w-4xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-xs font-black text-indigo-500 uppercase tracking-[0.4em] mb-4">Identification Numérique</h1>
                <h2 class="text-5xl font-black text-slate-900 dark:text-white tracking-tight">Devenir Membre</h2>
                <p class="text-lg text-slate-400 font-medium mt-6">Remplissez le formulaire ci-dessous pour intégrer la communauté CELPA-J Digital.</p>
            </div>

            <?php if ($success): ?>
                <div class="p-10 bg-emerald-50 dark:bg-emerald-900/20 border-2 border-emerald-100 dark:border-emerald-900/30 rounded-[48px] text-center mb-12">
                    <div class="w-20 h-20 bg-emerald-500 text-white rounded-3xl flex items-center justify-center text-3xl mx-auto mb-6 shadow-xl">
                        <i class="fas fa-check"></i>
                    </div>
                    <h3 class="text-3xl font-black text-emerald-700 dark:text-emerald-400 mb-4">Bienvenue !</h3>
                    <p class="text-emerald-600 dark:text-emerald-500 font-bold"><?php echo $success; ?></p>
                    <a href="index.php" class="mt-8 inline-block px-10 py-4 bg-emerald-600 text-white font-black rounded-2xl hover:bg-emerald-700 transition-all">Retour à l'accueil</a>
                </div>
            <?php elseif ($error && $allowPublic === '0'): ?>
                <div class="p-10 bg-red-50 dark:bg-red-900/20 border-2 border-red-100 dark:border-red-900/30 rounded-[48px] text-center mb-12">
                    <i class="fas fa-lock text-4xl text-red-500 mb-6"></i>
                    <p class="text-red-700 dark:text-red-400 font-black text-xl"><?php echo $error; ?></p>
                </div>
            <?php else: ?>
                <form action="register.php" method="POST" enctype="multipart/form-data" class="bg-white dark:bg-slate-900 rounded-[50px] p-10 md:p-20 shadow-2xl border border-slate-100 dark:border-slate-800 space-y-12">
                    <?php if ($error): ?>
                        <div class="p-4 bg-red-50 text-red-600 font-bold rounded-2xl border border-red-100">
                             <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Fast Selection (Simulation Google) -->
                    <div class="p-8 bg-slate-50 dark:bg-slate-800 rounded-[32px] border border-dashed border-slate-200 dark:border-slate-700 flex flex-col md:flex-row items-center justify-between gap-8">
                        <div>
                            <p class="text-sm font-black text-slate-900 dark:text-white">Inscription Rapide</p>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Utilisez votre compte Google pour pré-remplir</p>
                        </div>
                        <button type="button" onclick="alert('Simulation Google Login : Informations récupérées !')" class="px-8 py-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-white font-black text-xs uppercase tracking-widest rounded-xl hover:bg-slate-900 hover:text-white transition-all flex items-center gap-3">
                            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" class="w-5 h-5">
                            Continuer avec Google
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                        <div class="md:col-span-2 space-y-3 text-center">
                            <div class="w-32 h-32 rounded-[40px] bg-slate-50 dark:bg-slate-800 border-2 border-dashed border-slate-200 dark:border-slate-700 mx-auto flex items-center justify-center text-slate-300 relative group cursor-pointer overflow-hidden">
                                <i class="fas fa-user-plus text-3xl group-hover:scale-110 transition-transform"></i>
                                <input type="file" name="photo" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer">
                            </div>
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Photo de profil (Optionnel)</p>
                        </div>

                        <div class="space-y-4">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Nom Complet *</label>
                            <input type="text" name="full_name" required placeholder="Votre nom" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        </div>
                        <div class="space-y-4">
                             <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Téléphone *</label>
                             <input type="text" name="phone" required placeholder="+243..." class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        </div>
                        <div class="space-y-4">
                             <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Email</label>
                             <input type="email" name="email" placeholder="example@gmail.com" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        </div>
                        <div class="space-y-4">
                             <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Date de Naissance</label>
                             <input type="date" name="dob" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        </div>
                        <div class="md:col-span-2 space-y-4">
                             <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Sexe</label>
                             <div class="flex gap-6">
                                <label class="flex-1 flex items-center justify-center gap-4 py-4 bg-slate-50 dark:bg-slate-800 rounded-2xl cursor-pointer border-2 border-transparent has-[:checked]:border-indigo-600 transition-all">
                                    <input type="radio" name="gender" value="M" checked class="hidden">
                                    <span class="font-bold">Masculin</span>
                                </label>
                                <label class="flex-1 flex items-center justify-center gap-4 py-4 bg-slate-50 dark:bg-slate-800 rounded-2xl cursor-pointer border-2 border-transparent has-[:checked]:border-indigo-600 transition-all">
                                    <input type="radio" name="gender" value="F" class="hidden">
                                    <span class="font-bold">Féminin</span>
                                </label>
                             </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-6 bg-indigo-600 text-white font-black text-xl rounded-3xl shadow-2xl shadow-indigo-500/30 hover:bg-indigo-700 hover:-translate-y-1 active:translate-y-0 transition-all">
                        Envoyer ma demande d'adhésion
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
