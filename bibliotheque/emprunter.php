<?php
include('connexion.php');

$message = "";
$messageType = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $etudiant_id = $_POST['etudiant_id'];
    $livre_id = $_POST['livre_id'];

    $stmt = $conn->prepare("SELECT nb_exemplaires FROM livres WHERE id = ?");
    $stmt->bind_param("i", $livre_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $livre = $result->fetch_assoc();
        if ($livre['nb_exemplaires'] > 0) {
            $date_emprunt = date("Y-m-d");
            $date_retour_prevue = date("Y-m-d", strtotime("+14 days"));

            $insert = $conn->prepare("INSERT INTO emprunts (etudiant_id, livre_id, date_emprunt, date_retour_prevue) VALUES (?, ?, ?, ?)");
            $insert->bind_param("iiss", $etudiant_id, $livre_id, $date_emprunt, $date_retour_prevue);
            
            if ($insert->execute()) {
                $conn->query("UPDATE livres SET nb_exemplaires = nb_exemplaires - 1 WHERE id = $livre_id");
                $message = "L'emprunt a été enregistré avec succès !";
                $messageType = "success";
            } else {
                $message = "Erreur : " . $conn->error;
                $messageType = "error";
            }
        } else {
            $message = "Ce livre n’est plus disponible.";
            $messageType = "error";
        }
    }
}

$etudiants = $conn->query("SELECT * FROM etudiants ORDER BY nom ASC");
$livres = $conn->query("SELECT * FROM livres ORDER BY titre ASC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvel Emprunt | Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        
        .header-bg {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #1d4ed8 100%);
            position: relative;
            overflow: hidden;
        }

        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            filter: blur(60px);
            animation: float 25s infinite alternate ease-in-out;
        }

        @keyframes float {
            0% { transform: translate(0, 0); }
            100% { transform: translate(60px, -40px); }
        }

        .nav-link {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen">

    <!-- Hero Header (Matches Catalogue Style) -->
    <div class="header-bg pt-12 pb-32 px-6 relative">
        <div class="bubble w-80 h-80 -top-20 -left-20"></div>
        <div class="bubble w-64 h-64 top-10 right-10" style="animation-delay: -5s;"></div>

        <div class="max-w-7xl mx-auto relative z-10">
            <div class="flex flex-col md:flex-row justify-between items-center gap-8">
                <div>
                    <h1 class="text-4xl md:text-5xl font-extrabold text-white tracking-tight">
                        Nouvel <span class="text-blue-400">Emprunt</span>
                    </h1>
                    <p class="text-blue-100/80 text-lg mt-2">Enregistrez un prêt de livre pour un étudiant.</p>
                </div>

                <!-- Navigation Dock -->
                <nav class="flex flex-wrap gap-2 bg-black/10 backdrop-blur-md p-2 rounded-2xl border border-white/10">
                    <a href="emprunter.php" class="nav-link px-5 py-2.5 rounded-xl text-sm font-semibold text-white">Nouvel Emprunt</a>
                    <a href="liste_emprunts.php" class="nav-link px-5 py-2.5 rounded-xl text-sm font-semibold text-white">Liste Emprunts</a>
                    <a href="retour.php" class="nav-link px-5 py-2.5 rounded-xl text-sm font-semibold text-white">Retours</a>
                    <a href="book_inf.php" class="nav-link px-5 py-2.5 rounded-xl text-sm font-semibold bg-white text-black">Catalogue</a>
                </nav>
            </div>
        </div>
    </div>

    <!-- Main Content (Floating Card) -->
    <div class="max-w-xl mx-auto px-6 -mt-16 relative z-20 pb-20">
        <div class="bg-white rounded-[2.5rem] shadow-xl shadow-blue-900/5 p-8 md:p-12 border border-white">
            
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl text-sm font-bold flex items-center gap-3 <?= $messageType == 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-100' : 'bg-rose-50 text-rose-700 border border-rose-100' ?>">
                    <?php if($messageType == 'success'): ?>
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <?php else: ?>
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                    <?php endif; ?>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-8">
                <!-- Select Étudiant -->
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Sélectionner l'Étudiant</label>
                    <div class="relative">
                        <select name="etudiant_id" required class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white outline-none transition-all appearance-none cursor-pointer">
                            <option value="">Choisir un membre...</option>
                            <?php while($row = $etudiants->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nom']) ?> (<?= htmlspecialchars($row['email']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                        <div class="absolute right-5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Select Livre -->
                <div>
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Sélectionner le Livre</label>
                    <div class="relative">
                        <select name="livre_id" required class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 focus:bg-white outline-none transition-all appearance-none cursor-pointer">
                            <option value="">Choisir un ouvrage...</option>
                            <?php while($row = $livres->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" <?= $row['nb_exemplaires'] <= 0 ? 'disabled class="text-slate-300"' : '' ?>>
                                    <?= htmlspecialchars($row['titre']) ?> (<?= $row['nb_exemplaires'] ?> disponible)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <div class="absolute right-5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-5 px-4 rounded-[1.5rem] shadow-xl shadow-blue-200 transition-all active:scale-95 flex items-center justify-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4" />
                    </svg>
                    Confirmer l'emprunt
                </button>
            </form>

            <div class="mt-8 text-center">
                <a href="book_inf.php" class="text-xs font-black text-slate-300 uppercase tracking-widest hover:text-blue-500 transition-colors flex items-center justify-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Annuler et retourner
                </a>
            </div>
        </div>
    </div>

</body>
</html>
