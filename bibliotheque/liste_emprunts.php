<?php
include('connexion.php');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <title>Historique Étudiant | Dashboard</title>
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

    <!-- Hero Header -->
    <div class="header-bg pt-12 pb-32 px-6 relative">
        <div class="bubble w-80 h-80 -top-20 -left-20"></div>
        <div class="bubble w-64 h-64 top-10 right-10" style="animation-delay: -5s;"></div>

        <div class="max-w-7xl mx-auto relative z-10">
            <div class="flex flex-col md:flex-row justify-between items-center gap-8">
                <div>
                    <h1 class="text-4xl md:text-5xl font-extrabold text-white tracking-tight">
                        Historique <span class="text-blue-400">Étudiant</span>
                    </h1>
                    <p class="text-blue-100/80 text-lg mt-2">Consultez le dossier complet des emprunts passés et actuels.</p>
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

    <!-- Main Content -->
    <div class="max-w-6xl mx-auto px-6 -mt-16 relative z-20 pb-20 space-y-8">
        
        <!-- Search Card -->
        <div class="bg-white p-8 rounded-[2.5rem] shadow-xl shadow-blue-900/5 border border-white">
            <h2 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6 flex items-center gap-3">
                <span class="bg-blue-50 text-blue-600 p-2 rounded-lg text-lg">🔍</span> 
                Rechercher un dossier
            </h2>
            <form method="GET" action="" class="flex flex-wrap gap-4">
                <div class="flex-1 min-w-[280px]">
                    <input type="text" name="recherche" 
                        placeholder="Nom, Email ou ID de l'étudiant..." 
                        value="<?= isset($_GET['recherche']) ? htmlspecialchars($_GET['recherche']) : '' ?>"
                        required 
                        class="w-full px-6 py-4 bg-slate-50 border-2 border-slate-100 rounded-2xl focus:ring-4 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all font-medium">
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-4 rounded-2xl font-extrabold transition-all transform active:scale-95 shadow-xl shadow-blue-200">
                    Afficher l'historique
                </button>
            </form>
        </div>

        <?php
        if (isset($_GET['recherche']) && !empty(trim($_GET['recherche']))) {
            $recherche = trim($_GET['recherche']);
            $rechercheLike = "%" . $recherche . "%";

            $stmt = $conn->prepare("
                SELECT l.titre, l.auteur, e.date_emprunt, e.date_retour_prevue, e.date_retour_effective, et.nom, et.email
                FROM emprunts e
                JOIN livres l ON e.livre_id = l.id
                JOIN etudiants et ON e.etudiant_id = et.id
                WHERE et.email = ? OR et.id = ? OR et.nom LIKE ?
                ORDER BY e.date_emprunt DESC
            ");
            $stmt->bind_param("sss", $recherche, $recherche, $rechercheLike);
            $stmt->execute();
            $historique = $stmt->get_result();

            if ($historique && $historique->num_rows > 0) {
                $firstRow = $historique->fetch_assoc();
                $historique->data_seek(0); 
                ?>

                <div class="space-y-6">
                    <div class="flex items-center justify-between px-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center text-white text-xl font-bold shadow-lg shadow-blue-200">
                                <?= strtoupper(substr($firstRow['nom'], 0, 1)) ?>
                            </div>
                            <div>
                                <h3 class="text-xl font-extrabold text-slate-800"><?= htmlspecialchars($firstRow['nom']) ?></h3>
                                <p class="text-slate-400 text-sm font-medium"><?= htmlspecialchars($firstRow['email']) ?></p>
                            </div>
                        </div>
                        <span class="bg-blue-50 text-blue-600 text-xs font-black px-4 py-2 rounded-full uppercase tracking-widest"><?= $historique->num_rows ?> Transactions</span>
                    </div>
                    
                    <div class="bg-white shadow-xl shadow-blue-900/5 border border-white rounded-[2.5rem] overflow-hidden">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-slate-50/50 border-b border-slate-100">
                                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Ouvrage</th>
                                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Date Emprunt</th>
                                    <th class="px-8 py-5 text-[10px] font-black uppercase tracking-widest text-slate-400">Statut / Retour</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php while($row = $historique->fetch_assoc()): 
                                    $isReturned = !empty($row['date_retour_effective']);
                                    $dateE = date("d M, Y", strtotime($row['date_emprunt']));
                                    $dateR = $isReturned ? date("d M, Y", strtotime($row['date_retour_effective'])) : '—';
                                ?>
                                <tr class="hover:bg-blue-50/20 transition-colors group">
                                    <td class="px-8 py-6">
                                        <div class="text-md font-bold text-slate-800 group-hover:text-blue-600 transition-colors"><?= htmlspecialchars($row['titre']) ?></div>
                                        <div class="text-xs font-medium text-slate-400"><?= htmlspecialchars($row['auteur']) ?></div>
                                    </td>
                                    <td class="px-8 py-6 text-sm font-semibold text-slate-500"><?= $dateE ?></td>
                                    <td class="px-8 py-6">
                                        <?php if ($isReturned): ?>
                                            <div class="inline-flex items-center gap-2 py-2 px-4 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-600">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Rendu le <?= $dateR ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="inline-flex items-center gap-2 py-2 px-4 rounded-xl text-xs font-bold bg-amber-50 text-amber-600 border border-amber-100/50">
                                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> En cours
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php } else { ?>
                <div class="p-16 bg-white border-2 border-dashed border-slate-200 rounded-[2.5rem] text-center shadow-sm">
                    <div class="text-5xl mb-4 opacity-20">📂</div>
                    <h3 class="text-slate-800 text-xl font-bold">Aucun dossier trouvé</h3>
                    <p class="text-slate-400 mt-2">Vérifiez l'orthographe ou l'ID de l'étudiant.</p>
                </div>
            <?php }
        } ?>

        <div class="text-center pt-6">
            <a href="emprunter.php" class="inline-flex items-center gap-2 text-xs font-black text-slate-300 uppercase tracking-widest hover:text-blue-500 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Retourner à l'accueil
            </a>
        </div>
    </div>

</body>
</html>