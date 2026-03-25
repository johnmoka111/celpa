<?php
require_once __DIR__ . '/../init.php';

use Core\Auth;
use Core\Database;
use Core\Helpers;

Auth::requireRole(['super_admin', 'protocole', 'admin']);

$db = Database::getInstance();
$pageTitle = "Scanner les Cartes";

// Fetch active events (last 3 recent)
$activeEvents = $db->query("SELECT id, title FROM events ORDER BY event_date DESC LIMIT 5")->fetchAll();

include __DIR__ . '/../templates/dashboard_layout.php';
?>

<div class="max-w-4xl mx-auto space-y-10">
    <div class="text-center space-y-4">
        <h1 class="text-4xl font-black text-slate-900 dark:text-white">Scanner de Présences</h1>
        <p class="text-slate-500 dark:text-slate-400 font-bold">Sélectionnez une activité et scannez le QR Code de la carte de membre.</p>
    </div>

    <!-- Scanner Interface -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-start">
        
        <!-- Left: Camera -->
        <div class="space-y-8">
            <div class="bg-white dark:bg-slate-900 p-8 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800">
                <div class="space-y-4 mb-8">
                    <label class="text-xs font-black text-slate-400 uppercase tracking-widest ml-1">Événement Actif</label>
                    <select id="event-selector" class="w-full px-6 py-4 bg-slate-50 dark:bg-slate-800 border-2 border-slate-100 dark:border-slate-800 rounded-2xl font-bold text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-100 transition-all outline-none">
                        <?php foreach ($activeEvents as $e): ?>
                            <option value="<?php echo $e['id']; ?>"><?php echo Helpers::e($e['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="reader-container" class="relative aspect-square bg-slate-100 dark:bg-slate-800 rounded-[40px] overflow-hidden border-4 border-white dark:border-slate-700 shadow-inner">
                    <div id="reader" style="width: 100%; height: 100%;"></div>
                    <div id="scan-overlay" class="absolute inset-0 border-[60px] border-black/30 pointer-events-none flex items-center justify-center">
                         <div class="w-full h-full border-2 border-indigo-500 animate-pulse relative">
                             <div class="absolute top-0 left-0 w-8 h-8 border-t-8 border-l-8 border-indigo-400"></div>
                             <div class="absolute top-0 right-0 w-8 h-8 border-t-8 border-r-8 border-indigo-400"></div>
                             <div class="absolute bottom-0 left-0 w-8 h-8 border-b-8 border-l-8 border-indigo-400"></div>
                             <div class="absolute bottom-0 right-0 w-8 h-8 border-b-8 border-r-8 border-indigo-400"></div>
                         </div>
                    </div>
                </div>

                <div class="flex flex-col items-center mt-8 space-y-4">
                    <p id="status-text" class="text-sm font-bold text-slate-400 uppercase tracking-widest">En attente de scan...</p>
                    <button id="toggle-camera" class="px-8 py-4 bg-indigo-600 text-white font-black rounded-2xl hover:bg-indigo-700 transition-all flex items-center gap-3">
                        <i class="fas fa-camera"></i> Commencer le Scan
                    </button>
                    <button id="stop-camera" class="hidden px-8 py-4 bg-red-50 text-red-500 font-black rounded-2xl hover:bg-red-100 transition-all">
                        Arrêter
                    </button>
                </div>
            </div>
        </div>

        <!-- Right: Real-time Result -->
        <div class="space-y-6">
             <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] ml-4">Dernier Scan</h3>
             <div id="result-card" class="bg-white dark:bg-slate-900 p-10 rounded-[48px] shadow-sm border border-slate-100 dark:border-slate-800 hidden animate-fade-in">
                 <div class="flex items-center gap-6">
                    <div id="member-photo" class="w-24 h-24 rounded-3xl bg-slate-100 dark:bg-slate-800 overflow-hidden border-4 border-white dark:border-slate-700 shadow-lg">
                        <img src="" class="w-full h-full object-cover hidden">
                        <div class="placeholder w-full h-full flex items-center justify-center text-slate-300">
                             <i class="fas fa-user text-3xl"></i>
                        </div>
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-emerald-500 uppercase tracking-widest mb-1">Pointage réussi !</p>
                        <h2 id="member-name" class="text-2xl font-black text-slate-900 dark:text-white uppercase leading-tight">...</h2>
                        <p id="member-matricule" class="text-sm font-bold text-slate-400 mt-1">...</p>
                    </div>
                 </div>
                 <div class="mt-8 pt-8 border-t border-slate-50 dark:border-slate-800">
                     <p id="scan-message" class="text-sm font-bold text-slate-600 dark:text-slate-400 italic">Bienvenue au culte !</p>
                 </div>
             </div>

             <!-- Placeholder when no result -->
             <div id="result-placeholder" class="bg-indigo-50/50 dark:bg-indigo-900/10 border-2 border-dashed border-indigo-100 dark:border-indigo-900/30 p-12 rounded-[48px] flex flex-col items-center justify-center text-center opacity-40">
                <i class="fas fa-id-card text-5xl text-indigo-300 mb-4"></i>
                <p class="font-bold text-indigo-400 uppercase tracking-widest text-xs">En attente de résultat</p>
             </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
    let html5QrCode = null;
    const scanner = document.getElementById('reader');
    const toggleBtn = document.getElementById('toggle-camera');
    const stopBtn = document.getElementById('stop-camera');
    const statusText = document.getElementById('status-text');
    const resultCard = document.getElementById('result-card');
    const resultPlaceholder = document.getElementById('result-placeholder');
    const eventSelector = document.getElementById('event-selector');

    toggleBtn.addEventListener('click', () => {
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode("reader");
        }
        
        const config = { fps: 10, qrbox: { width: 250, height: 250 } };
        
        html5QrCode.start(
            { facingMode: "environment" }, 
            config,
            (decodedText) => {
                // Play success sound
                playSound();
                processScan(decodedText);
            },
            (errorMessage) => { }
        ).catch((err) => {
            alert("Erreur caméra : " + err);
        });

        toggleBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        statusText.innerText = "Scanner en cours...";
        statusText.classList.replace('text-slate-400', 'text-emerald-500');
    });

    stopBtn.addEventListener('click', () => {
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                toggleBtn.classList.remove('hidden');
                stopBtn.classList.add('hidden');
                statusText.innerText = "Scanner en pause";
                statusText.classList.replace('text-emerald-500', 'text-slate-400');
            });
        }
    });

    function processScan(qrText) {
        // Extract matricule from URL if it's a URL
        let matricule = qrText;
        if (qrText.includes('maticule=')) {
            matricule = qrText.split('matricule=')[1];
        } else if (qrText.includes('/')) {
            const parts = qrText.split('=');
            matricule = parts[parts.length - 1];
        }

        const eventId = eventSelector.value;
        statusText.innerText = "Traitement du matricule : " + matricule;

        // AJAX Call
        const formData = new FormData();
        formData.append('matricule', matricule);
        formData.append('event_id', eventId);

        fetch('api_attendance.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            displayResult(data);
        })
        .catch(error => {
            console.error('Error:', error);
            statusText.innerText = "Erreur de connexion.";
        });
    }

    function displayResult(data) {
        resultPlaceholder.classList.add('hidden');
        resultCard.classList.remove('hidden');
        
        const nameEl = document.getElementById('member-name');
        const matriculeEl = document.getElementById('member-matricule');
        const photoEl = document.querySelector('#member-photo img');
        const placeholderEl = document.querySelector('#member-photo .placeholder');
        const msgEl = document.getElementById('scan-message');

        if (data.success) {
            nameEl.innerText = data.member.full_name;
            matriculeEl.innerText = data.member.matricule;
            msgEl.innerText = data.message;
            msgEl.classList.replace('text-red-500', 'text-emerald-600');
            
            if (data.member.photo) {
                photoEl.src = '<?php echo SITE_URL; ?>/' + data.member.photo;
                photoEl.classList.remove('hidden');
                placeholderEl.classList.add('hidden');
            } else {
                photoEl.classList.add('hidden');
                placeholderEl.classList.remove('hidden');
            }
        } else {
            nameEl.innerText = "Erreur !";
            msgEl.innerText = data.message;
            msgEl.classList.add('text-red-500');
            matriculeEl.innerText = "";
            photoEl.classList.add('hidden');
            placeholderEl.classList.remove('hidden');
        }

        // Auto-reset message setelah 3 detik
        setTimeout(() => {
            statusText.innerText = "Scanner en cours...";
        }, 3000);
    }

    function playSound() {
        const audio = new Audio('https://www.soundjay.com/buttons/beep-01a.mp3');
        audio.play().catch(e => {});
    }
</script>

<style>
@keyframes fade-in {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.animate-fade-in {
    animation: fade-in 0.4s ease-out forwards;
}
#reader video {
    object-fit: cover !important;
    border-radius: 36px;
}
</style>

<?php 
echo '</div> </main> </div>';
include __DIR__ . '/../templates/footer.php'; 
?>
