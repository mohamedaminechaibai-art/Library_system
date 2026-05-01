<?php
include('connexion.php');
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// Statistics
$stats_books = $conn->query("SELECT SUM(nb_exemplaires) as total_stock, COUNT(*) as unique_titles FROM livres")->fetch_assoc();
$stats_loans = $conn->query("SELECT COUNT(*) as active_loans FROM emprunts WHERE date_retour_effective IS NULL")->fetch_assoc();
$stats_students = $conn->query("SELECT COUNT(*) as total_students FROM etudiants")->fetch_assoc();

$search_query = isset($_GET['search']) ? trim($_GET['search']) : "";
$books_data = [];

if (!empty($search_query)) {
    $search_param = "%" . $search_query . "%";
    $stmt = $conn->prepare("SELECT id, titre, auteur, nb_exemplaires FROM livres WHERE titre LIKE ?");
    $stmt->bind_param("s", $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $book_id = $row['id'];
        $loan_stmt = $conn->prepare("
            SELECT s.nom, s.email FROM emprunts e
            JOIN etudiants s ON e.etudiant_id = s.id
            WHERE e.livre_id = ? AND e.date_retour_effective IS NULL
        ");
        $loan_stmt->bind_param("i", $book_id);
        $loan_stmt->execute();
        $row['current_borrowers'] = $loan_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $books_data[] = $row;
    }
} else {
    $res = $conn->query("SELECT id, titre, auteur, nb_exemplaires FROM livres ORDER BY titre ASC LIMIT 15");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $book_id = $row['id'];
            $loan_stmt = $conn->prepare("
                SELECT s.nom, s.email FROM emprunts e
                JOIN etudiants s ON e.etudiant_id = s.id
                WHERE e.livre_id = ? AND e.date_retour_effective IS NULL
            ");
            $loan_stmt->bind_param("i", $book_id);
            $loan_stmt->execute();
            $row['current_borrowers'] = $loan_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $books_data[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <title>Dashboard Bibliothèque</title>
    <style>
        body { font-family: 'Outfit', sans-serif; }
        .header-bg {
            background-color: #1e40af;
            background-image: 
                radial-gradient(at 0% 0%, hsla(225,39%,30%,1) 0, transparent 50%), 
                radial-gradient(at 50% 0%, hsla(225,39%,20%,1) 0, transparent 50%), 
                radial-gradient(at 100% 0%, hsla(225,39%,30%,1) 0, transparent 50%);
            position: relative;
            overflow: hidden;
        }
        .bubble {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(40px);
            animation: float 20s infinite alternate;
        }
        @keyframes float {
            from { transform: translateY(0px) translateX(0px); }
            to { transform: translateY(-50px) translateX(50px); }
        }
    </style>
</head>
<body class="bg-[#F3F4F6] text-slate-900 min-h-screen">

    <!-- Header Section -->
    <div class="header-bg pt-12 pb-24 px-6 relative">
        <div class="bubble w-64 h-64 -top-10 -left-10"></div>
        <div class="bubble w-96 h-96 top-20 -right-20" style="animation-delay: -5s;"></div>

        <div class="max-w-7xl mx-auto relative z-10">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
                <div class="space-y-2">
                    <a href="emprunter.php" class="inline-flex items-center gap-2 text-blue-200 hover:text-white transition-colors text-sm font-medium mb-2 group">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 transform group-hover:-translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Retour au menu
                    </a>
                    <h1 class="text-4xl md:text-5xl font-extrabold text-white tracking-tight">
                        Catalogue <span class="text-blue-400">Interactif</span>
                    </h1>
                    <p class="text-blue-100/80 text-lg max-w-xl">Consultez la disponibilité des ouvrages et localisez les exemplaires empruntés.</p>
                </div>

                <form method="GET" action="" class="w-full md:w-[400px]">
                    <div class="relative group">
                        <input type="text" name="search" placeholder="Nom du livre..." 
                            value="<?= htmlspecialchars($search_query) ?>"
                            class="w-full bg-white/10 border border-white/20 backdrop-blur-md rounded-2xl py-4 pl-12 pr-4 text-white placeholder-blue-200 outline-none focus:ring-4 focus:ring-blue-500/30 focus:bg-white/20 transition-all">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-blue-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="max-w-7xl mx-auto px-6 -mt-12 relative z-20 pb-20">
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-12">
            <?php 
            $stats_data = [
                ['Livres', $stats_books['total_stock'], 'bg-white'],
                ['Titres', $stats_books['unique_titles'], 'bg-white'],
                ['Prêts', $stats_loans['active_loans'], 'bg-white'],
                ['Membres', $stats_students['total_students'], 'bg-white']
            ];
            foreach ($stats_data as $s): ?>
            <div class="p-6 rounded-3xl shadow-xl shadow-blue-900/5 <?= $s[2] ?> border border-white">
                <p class="text-slate-400 text-[11px] font-bold uppercase tracking-[0.1em] mb-1"><?= $s[0] ?></p>
                <h4 class="text-3xl font-extrabold text-slate-800"><?= $s[1] ?? 0 ?></h4>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Book Display -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <?php if (empty($books_data)): ?>
                <div class="lg:col-span-2 py-20 bg-white rounded-[2.5rem] text-center shadow-sm border border-slate-100">
                    <p class="text-slate-400 text-lg">Aucun ouvrage trouvé.</p>
                </div>
            <?php else: ?>
                <?php foreach ($books_data as $book): ?>
                <div class="group bg-white rounded-[2.5rem] border border-slate-100 p-8 shadow-sm hover:shadow-2xl hover:shadow-blue-500/10 transition-all duration-300">
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-3 py-1 rounded-full uppercase tracking-widest mb-3 inline-block">Référence</span>
                            <h3 class="text-2xl font-extrabold text-slate-800 leading-tight group-hover:text-blue-700 transition-colors">
                                <?= htmlspecialchars($book['titre']) ?>
                            </h3>
                            <p class="text-slate-400 font-medium mt-1">Auteur: <?= htmlspecialchars($book['auteur']) ?></p>
                        </div>
                        <div class="flex flex-col items-center">
                            <span class="text-[28px] font-black <?= $book['nb_exemplaires'] > 0 ? 'text-emerald-500' : 'text-rose-500' ?>">
                                <?= $book['nb_exemplaires'] ?>
                            </span>
                            <span class="text-[10px] font-bold text-slate-300 uppercase tracking-tighter">Stock</span>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-50">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 text-blue-500" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                            </svg>
                            Statut :
                        </p>
                        
                        <?php if (!empty($book['current_borrowers'])): ?>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($book['current_borrowers'] as $borrower): ?>
                                    <div class="flex items-center gap-3 p-2 pr-4 bg-slate-50 rounded-2xl border border-slate-100 hover:border-blue-200 transition-colors">
                                        <div class="w-8 h-8 bg-blue-600 text-white rounded-xl flex items-center justify-center font-bold text-xs">
                                            <?= strtoupper(substr($borrower['nom'], 0, 1)) ?>
                                        </div>
                                        <div class="overflow-hidden">
                                            <p class="text-xs font-bold text-slate-700 truncate"><?= htmlspecialchars($borrower['nom']) ?></p>
                                            <p class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($borrower['email']) ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($book['nb_exemplaires'] > 0): ?>
                            <div class="bg-emerald-50 text-emerald-600 text-xs font-bold py-2 px-4 rounded-xl inline-flex items-center gap-2">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                Libre pour emprunt
                            </div>
                        <?php else: ?>
                            <div class="bg-rose-50 text-rose-600 text-xs font-bold py-2 px-4 rounded-xl inline-flex items-center gap-2">
                                <span class="w-1.5 h-1.5 bg-rose-500 rounded-full"></span>
                                Actuellement indisponible (Stock épuisé)
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>