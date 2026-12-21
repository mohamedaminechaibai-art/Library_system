<?php
include('connexion.php');
$message = "";
$messageType = "";

// 1. Handle the Form Submission (Clôturer l'emprunt)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirmer_retour'])) {
    $emprunt_id = $_POST['emprunt_id'];

    $stmt = $conn->prepare("SELECT livre_id FROM emprunts WHERE id = ? AND date_retour_effective IS NULL");
    $stmt->bind_param("i", $emprunt_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $emprunt = $result->fetch_assoc();
        $livre_id = $emprunt['livre_id'];
        $date_retour_effective = date("Y-m-d");

        $update_retour = $conn->prepare("UPDATE emprunts SET date_retour_effective = ? WHERE id = ?");
        $update_retour->bind_param("si", $date_retour_effective, $emprunt_id);

        if ($update_retour->execute()) {
            // Secure update for book count
            $stmt_inc = $conn->prepare("UPDATE livres SET nb_exemplaires = nb_exemplaires + 1 WHERE id = ?");
            $stmt_inc->bind_param("i", $livre_id);
            $stmt_inc->execute();
            
            $message = "Retour enregistré avec succès ! Le livre est de nouveau disponible.";
            $messageType = "success";
        }
    } else {
        $message = "Erreur : Emprunt introuvable.";
        $messageType = "error";
    }
}

// 2. Fetch only students who have active loans
$etudiants_actifs = $conn->query("
    SELECT DISTINCT s.id, s.nom, s.email 
    FROM etudiants s
    JOIN emprunts e ON s.id = e.etudiant_id
    WHERE e.date_retour_effective IS NULL
    ORDER BY s.nom ASC
");

// 3. If a student is selected via GET or POST, fetch their specific books
$selected_student = isset($_REQUEST['etudiant_id']) ? $_REQUEST['etudiant_id'] : null;
$livres_a_rendre = [];
if ($selected_student) {
    $stmt_books = $conn->prepare("
        SELECT e.id as emprunt_id, b.titre, e.date_emprunt 
        FROM emprunts e
        JOIN livres b ON e.livre_id = b.id
        WHERE e.etudiant_id = ? AND e.date_retour_effective IS NULL
    ");
    $stmt_books->bind_param("i", $selected_student);
    $stmt_books->execute();
    $livres_a_rendre = $stmt_books->get_result();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retours | Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .header-bg { background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #1d4ed8 100%); position: relative; overflow: hidden; }
        .bubble { position: absolute; background: rgba(255, 255, 255, 0.08); border-radius: 50%; filter: blur(60px); animation: float 25s infinite alternate ease-in-out; }
        @keyframes float { 0% { transform: translate(0, 0); } 100% { transform: translate(60px, -40px); } }
        .nav-link { transition: all 0.3s ease; }
        .nav-link:hover { background: rgba(255, 255, 255, 0.15); transform: translateY(-2px); }
    </style>
</head>
<body class="bg-[#F8FAFC] min-h-screen">

    <div class="header-bg pt-12 pb-32 px-6 relative">
        <div class="bubble w-80 h-80 -top-20 -left-20"></div>
        <div class="max-w-7xl mx-auto relative z-10 flex flex-col md:flex-row justify-between items-center gap-8">
            <div>
                <h1 class="text-4xl font-extrabold text-white tracking-tight">Gestion des <span class="text-blue-400">Retours</span></h1>
                <p class="text-blue-100/80 mt-2">Remise en rayon par étudiant.</p>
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

    <div class="max-w-2xl mx-auto px-6 -mt-16 relative z-20 pb-20">
        <div class="bg-white rounded-[2.5rem] shadow-xl p-8 md:p-12 border border-white">
            
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl text-sm font-bold flex items-center gap-3 <?= $messageType == 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                    <span class="w-2 h-2 rounded-full <?= $messageType == 'success' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <!-- Step 1: Select Student -->
            <form method="GET" action="" class="mb-10">
                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 ml-1">1. Choisir l'étudiant</label>
                <select name="etudiant_id" onchange="this.form.submit()" class="w-full px-6 py-5 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:border-blue-500 outline-none appearance-none cursor-pointer">
                    <option value="">-- Sélectionner un étudiant ayant un emprunt --</option>
                    <?php while($row = $etudiants_actifs->fetch_assoc()): ?>
                        <option value="<?= $row['id'] ?>" <?= $selected_student == $row['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($row['nom']) ?> (<?= htmlspecialchars($row['email']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>

            <?php if ($selected_student && $livres_a_rendre->num_rows > 0): ?>
                <!-- Step 2: Select Book and Confirm -->
                <form method="POST" action="" class="space-y-8 animate-in fade-in duration-500">
                    <input type="hidden" name="etudiant_id" value="<?= $selected_student ?>">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-4 ml-1">2. Quel livre est rendu ?</label>
                        <div class="relative">
                            <select name="emprunt_id" required class="w-full px-6 py-5 bg-blue-50/50 border-2 border-blue-100 rounded-2xl focus:border-blue-500 outline-none appearance-none cursor-pointer font-semibold text-blue-900">
                                <?php while($book = $livres_a_rendre->fetch_assoc()): ?>
                                    <option value="<?= $book['emprunt_id'] ?>">
                                        "<?= htmlspecialchars($book['titre']) ?>" — Emprunté le <?= date("d/m/Y", strtotime($book['date_emprunt'])) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="confirmer_retour" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-extrabold py-5 px-6 rounded-[1.5rem] shadow-xl shadow-blue-200 transition-all transform active:scale-95 flex items-center justify-center gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        Valider le retour
                    </button>
                </form>
            <?php elseif ($selected_student): ?>
                <p class="text-center text-slate-400 py-10 font-medium italic">Cet étudiant n'a plus de livres à rendre.</p>
            <?php endif; ?>

            <div class="mt-12 pt-8 border-t border-slate-100 flex justify-center gap-6">
                <a href="liste_emprunts.php" class="text-xs font-black text-slate-300 hover:text-blue-500 uppercase tracking-widest transition-colors">Voir l'historique</a>
            </div>
        </div>
    </div>

</body>
</html>
