<?php
session_start();
require_once 'config.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Vérifie que l'utilisateur est connecté et est un professeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

$professeur_id = $_SESSION['user_id'];

// Récupérer les informations du professeur
$stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->execute([$professeur_id]);
$prof = $stmt->fetch(PDO::FETCH_ASSOC);
$prof_nom = $prof['prenom'] . ' ' . $prof['nom'];

// Traduction du jour anglais vers français (minuscule)
$jours = [
    'monday'    => 'lundi',
    'tuesday'   => 'mardi',
    'wednesday' => 'mercredi',
    'thursday'  => 'jeudi',
    'friday'    => 'vendredi',
    'saturday'  => 'samedi',
    'sunday'    => 'dimanche'
];
$jour_anglais = strtolower(date('l'));
$jour_fr = $jours[$jour_anglais] ?? $jour_anglais;

// Définition des créneaux horaires (incluant les créneaux de soirée)
$creneaux_horaires = [
    1 => ['debut' => '08:00', 'fin' => '10:00', 'nom' => '8h00 - 10h00'],
    2 => ['debut' => '10:00', 'fin' => '12:00', 'nom' => '10h00 - 12h00'],
    3 => ['debut' => '14:00', 'fin' => '16:00', 'nom' => '14h00 - 16h00'],
    4 => ['debut' => '16:00', 'fin' => '18:00', 'nom' => '16h00 - 18h00'],
    5 => ['debut' => '18:00', 'fin' => '20:00', 'nom' => '18h00 - 20h00'],
    6 => ['debut' => '20:00', 'fin' => '22:00', 'nom' => '20h00 - 22h00'],
    7 => ['debut' => '22:00', 'fin' => '23:59', 'nom' => '22h00 - 23h59'],
    8 => ['debut' => '23:00', 'fin' => '00:00', 'nom' => '23h00 - 00h00']
];

// Fonction pour détecter le créneau actuel
function getCreneauActuel($creneaux) {
    $heure_actuelle = date('H:i');
    
    foreach ($creneaux as $num => $creneau) {
        $debut = $creneau['debut'];
        $fin = $creneau['fin'];
        
        // Gérer le cas spécial de minuit (00:00)
        if ($fin === '00:00') {
            $fin = '23:59';
        }
        
        if ($heure_actuelle >= $debut && $heure_actuelle <= $fin) {
            return $num;
        }
    }
    
    return null; // Aucun cours en ce moment
}

// Détecter le créneau actuel ou forcer l'affichage d'un créneau spécifique
$force_creneau = isset($_GET['creneau']) ? (int)$_GET['creneau'] : null;
$creneau_actuel = $force_creneau ?? getCreneauActuel($creneaux_horaires);

// Récupère les créneaux du jour depuis la nouvelle table emplois_creneaux
$stmt = $pdo->prepare("
    SELECT 
        ec.*,
        m.nom AS matiere_nom,
        f.nom AS filiere_nom,
        n.code AS niveau_code,
        u.nom AS prof_nom,
        u.prenom AS prof_prenom
    FROM emplois_creneaux ec
    JOIN matieres m ON ec.matiere_id = m.id
    JOIN filieres f ON ec.filiere_id = f.id
    JOIN niveaux n ON ec.niveau_id = n.id
    LEFT JOIN users u ON ec.professeur_id = u.id
    WHERE LOWER(ec.jour) = ? 
    AND ec.professeur_id = ?
    ORDER BY ec.heure_debut
");
$stmt->execute([$jour_fr, $professeur_id]);
$cours_du_jour = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cours_trouve = false;
$cours_actuel = null;
$cours_disponibles = [];

// Parcourir tous les créneaux du professeur pour ce jour
foreach ($cours_du_jour as $creneau) {
    // Déterminer le numéro de créneau en fonction de l'heure
    $heure_debut = substr($creneau['heure_debut'], 0, 5); // Extraire HH:MM
    $heure_fin = substr($creneau['heure_fin'], 0, 5); // Extraire HH:MM
    $creneau_num = null;
    
    // Chercher le créneau correspondant
    foreach ($creneaux_horaires as $num => $horaire) {
        if ($heure_debut == $horaire['debut']) {
            $creneau_num = $num;
            break;
        }
    }
    
    // Si aucun créneau prédéfini ne correspond, créer un créneau dynamique
    if ($creneau_num === null) {
        // Ajouter ce créneau aux créneaux horaires disponibles
        $creneau_num = count($creneaux_horaires) + 1;
        $creneaux_horaires[$creneau_num] = [
            'debut' => $heure_debut,
            'fin' => $heure_fin,
            'nom' => $heure_debut . ' - ' . $heure_fin
        ];
    }
    
    // Si on a un créneau actuel et que c'est celui-ci
    if ($creneau_actuel !== null && $creneau_num === $creneau_actuel && !$cours_trouve) {
        // Récupère les étudiants de cette filière et niveau
        $stmt = $pdo->prepare("
            SELECT e.id, u.nom, u.prenom
            FROM etudiants e
            JOIN users u ON u.id = e.user_id
            WHERE e.filiere_id = ? AND e.niveau_id = ?
            ORDER BY u.nom, u.prenom
        ");
        $stmt->execute([$creneau['filiere_id'], $creneau['niveau_id']]);
        $etudiants = $stmt->fetchAll();
        
        // Stocker les informations du cours actuel
        $cours_actuel = [
            'matiere_id' => $creneau['matiere_id'],
            'matiere_nom' => $creneau['matiere_nom'],
            'filiere_nom' => $creneau['filiere_nom'],
            'niveau_code' => $creneau['niveau_code'],
            'filiere_id' => $creneau['filiere_id'],
            'niveau_id' => $creneau['niveau_id'],
            'etudiants' => $etudiants,
            'creneau' => $creneaux_horaires[$creneau_actuel],
            'salle' => $creneau['salle'],
            'type_cours' => $creneau['type_cours']
        ];
        
        $cours_trouve = true;
    }
    
    // Compter les étudiants pour ce cours
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM etudiants e
        WHERE e.filiere_id = ? AND e.niveau_id = ?
    ");
    $stmt->execute([$creneau['filiere_id'], $creneau['niveau_id']]);
    $count = $stmt->fetch();
    
    // Ajouter à la liste des cours disponibles
    $cours_disponibles[] = [
        'matiere_id' => $creneau['matiere_id'],
        'matiere_nom' => $creneau['matiere_nom'],
        'filiere_nom' => $creneau['filiere_nom'],
        'niveau_code' => $creneau['niveau_code'],
        'creneau' => [
            'debut' => $creneau['heure_debut'],
            'fin' => $creneau['heure_fin'],
            'nom' => substr($creneau['heure_debut'], 0, 5) . ' - ' . substr($creneau['heure_fin'], 0, 5)
        ],
        'creneau_num' => $creneau_num,
        'filiere_id' => $creneau['filiere_id'],
        'niveau_id' => $creneau['niveau_id'],
        'nb_etudiants' => $count['total'] ?? 0,
        'salle' => $creneau['salle'],
        'type_cours' => $creneau['type_cours']
    ];
}

// Statistiques
$total_cours = count($cours_disponibles);
$heure_actuelle = date('H:i');
$date_actuelle = date('d/m/Y');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste de Présence - I2SN School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #48bb78;
            --danger-color: #f56565;
            --warning-color: #ed8936;
            --info-color: #4299e1;
            --sidebar-width: 280px;
        }

        /* Thème Clair (par défaut) */
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #2d3748;
            transition: all 0.3s ease;
        }

        body.light-theme {
            --dark-bg: #1a202c;
            --darker-bg: #0f1419;
            --light-bg: #f7fafc;
            --text-dark: #2d3748;
            --text-light: #cbd5e0;
            --border-color: #e2e8f0;
            --card-bg: #ffffff;
            --sidebar-bg-start: #0f1419;
            --sidebar-bg-end: #1a202c;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        /* Thème Sombre */
        body.dark-theme {
            --dark-bg: #1a1a2e;
            --darker-bg: #16213e;
            --light-bg: #0f3460;
            --text-dark: #eaeaea;
            --text-light: #94a3b8;
            --border-color: #334155;
            --card-bg: #1e293b;
            --sidebar-bg-start: #0a0e27;
            --sidebar-bg-end: #16213e;
            background: linear-gradient(135deg, #0a0e27 0%, #16213e 100%);
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--sidebar-bg-start) 0%, var(--sidebar-bg-end) 100%);
            color: white;
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin: 0 auto 10px;
            display: block;
            border: 3px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .sidebar-logo:hover {
            transform: scale(1.05);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .sidebar-header h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: white;
            margin: 0;
        }

        .sidebar-header p {
            font-size: 0.875rem;
            color: var(--text-light);
            opacity: 0.8;
        }

        .sidebar-nav {
            padding: 1.5rem 0;
        }

        .nav-item {
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: var(--text-light);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-item:hover,
        .nav-item.active {
            background: rgba(102, 126, 234, 0.1);
            border-left-color: var(--primary-color);
            color: white;
        }

        .nav-item i {
            width: 20px;
            text-align: center;
        }

        /* Theme Toggle Button */
        .theme-toggle {
            position: fixed;
            bottom: 2rem;
            left: calc(var(--sidebar-width) + 2rem);
            z-index: 1001;
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: 50px;
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            font-weight: 600;
            color: var(--text-dark);
        }

        .theme-toggle:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .theme-toggle i {
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }

        .theme-toggle:hover i {
            transform: rotate(180deg);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }

        .top-bar {
            background: var(--card-bg);
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }

        .top-bar-left h1 {
            font-size: 1.75rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .top-bar-left p {
            color: #718096;
            font-size: 0.9rem;
        }

        body.dark-theme .top-bar-left p {
            color: var(--text-light);
        }

        .top-bar-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .current-time {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease;
        }

        body.dark-theme .stat-card {
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        body.dark-theme .stat-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.4);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.violet {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%);
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
        }

        .stat-content h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
        }

        .stat-content p {
            color: #718096;
            font-size: 0.9rem;
        }

        /* Cours Actuel Section */
        .cours-actuel-card {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
            animation: fadeIn 0.5s ease;
            transition: all 0.3s ease;
        }

        body.dark-theme .cours-actuel-card {
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .cours-actuel-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .cours-actuel-header i {
            font-size: 2rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .cours-actuel-header h2 {
            font-size: 1.5rem;
            color: var(--text-dark);
        }

        .cours-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 10px;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-item i {
            color: var(--primary-color);
        }

        .info-item strong {
            color: var(--text-dark);
            margin-right: 0.25rem;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: fadeIn 0.5s ease;
            transition: all 0.3s ease;
        }

        .alert-info {
            background: #ebf8ff;
            border-left: 4px solid var(--info-color);
            color: #2c5282;
        }

        body.dark-theme .alert-info {
            background: rgba(66, 153, 225, 0.1);
            color: #90cdf4;
        }

        .alert-warning {
            background: #fffaf0;
            border-left: 4px solid var(--warning-color);
            color: #7c2d12;
        }

        body.dark-theme .alert-warning {
            background: rgba(237, 137, 54, 0.1);
            color: #fbd38d;
        }

        .alert i {
            font-size: 1.5rem;
        }

        /* Students Table */
        .students-table {
            background: var(--card-bg);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        body.dark-theme .students-table {
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .table-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            font-size: 1.25rem;
            font-weight: 600;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }

        .search-box input {
            background: none;
            border: none;
            color: white;
            outline: none;
            width: 200px;
        }

        .search-box input::placeholder {
            color: rgba(255,255,255,0.7);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--light-bg);
        }

        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        td {
            padding: 1rem;
            border-top: 1px solid var(--border-color);
            color: var(--text-dark);
        }

        tbody tr {
            transition: background 0.2s ease;
        }

        tbody tr:hover {
            background: var(--light-bg);
        }

        .checkbox-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .custom-checkbox {
            width: 24px;
            height: 24px;
            cursor: pointer;
            accent-color: var(--primary-color);
        }

        /* Form Actions */
        .form-actions {
            padding: 1.5rem;
            background: var(--light-bg);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            font-family: 'Poppins', sans-serif;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: var(--card-bg);
            color: var(--text-dark);
            border: 2px solid var(--border-color);
        }

        .btn-secondary:hover {
            background: var(--light-bg);
        }

        /* Cours Disponibles */
        .cours-list {
            background: var(--card-bg);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-top: 2rem;
            transition: all 0.3s ease;
        }

        body.dark-theme .cours-list {
            box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .cours-list h3 {
            font-size: 1.25rem;
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .cours-items {
            display: grid;
            gap: 1rem;
        }

        .cours-item {
            padding: 1rem;
            background: var(--light-bg);
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .cours-item:hover {
            background: #e6f2ff;
            border-left-color: var(--primary-color);
        }

        body.dark-theme .cours-item {
            background: rgba(102, 126, 234, 0.05);
        }

        body.dark-theme .cours-item:hover {
            background: rgba(102, 126, 234, 0.15);
        }

        .cours-item-info {
            flex: 1;
        }

        .cours-item-info h4 {
            color: var(--text-dark);
            margin-bottom: 0.25rem;
        }

        .cours-item-info p {
            color: #718096;
            font-size: 0.85rem;
        }

        body.dark-theme .cours-item-info p {
            color: var(--text-light);
        }

        .cours-item-meta {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .badge {
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .badge-success {
            background: var(--success-color);
            color: white;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .top-bar {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .stats-container {
                grid-template-columns: 1fr;
            }

            .cours-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="light-theme">
    <!-- Theme Toggle Button -->
    <div class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
        <i class="fas fa-moon" id="themeIcon"></i>
        <span id="themeText">Mode Sombre</span>
    </div>

    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="logo.webp" alt="I2SN Logo" class="sidebar-logo" style="width: 60px; height: 60px; border-radius: 50%; margin-bottom: 10px; border: 3px solid rgba(255, 255, 255, 0.2);">
                <h2>I2SN Professeur</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="teacher_dashboard.php" class="nav-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="teacher_dashboard.php#notes" class="nav-item">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Gestion des Notes</span>
                </a>
                <a href="presence_liste.php" class="nav-item active">
                    <i class="fas fa-user-check"></i>
                    <span>Liste de Présence</span>
                </a>
                <a href="teacher_dashboard.php#emploi" class="nav-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Emploi du Temps</span>
                </a>
                <a href="teacher_dashboard.php#messages" class="nav-item">
                    <i class="fas fa-envelope"></i>
                    <span>Messages</span>
                </a>
                <a href="change_password.php" class="nav-item">
                    <i class="fas fa-lock"></i>
                    <span>Mot de passe</span>
                </a>
                <a href="logout.php" class="nav-item" style="margin-top: 2rem; color: var(--danger-color);">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Déconnexion</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Liste de Présence</h1>
                    <p>Professeur: <?php echo htmlspecialchars($prof_nom); ?> • <?php echo ucfirst($jour_fr) . ', ' . $date_actuelle; ?></p>
                </div>
                <div class="top-bar-right">
                    <div class="current-time">
                        <i class="fas fa-clock"></i>
                        <span id="heure"><?php echo $heure_actuelle; ?></span>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon violet">
                        <i class="fas fa-book"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $total_cours; ?></h3>
                        <p>Cours du jour</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $creneau_actuel !== null ? "Créneau $creneau_actuel" : "Hors créneau"; ?></h3>
                        <p><?php echo ($creneau_actuel !== null && isset($creneaux_horaires[$creneau_actuel])) ? $creneaux_horaires[$creneau_actuel]['nom'] : "Aucun cours maintenant"; ?></p>
                    </div>
                </div>
                <?php if ($cours_trouve && $cours_actuel): ?>
                <div class="stat-card">
                    <div class="stat-icon blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo count($cours_actuel['etudiants']); ?></h3>
                        <p>Étudiants inscrits</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo htmlspecialchars($cours_actuel['matiere_nom']); ?></h3>
                        <p>Matière en cours</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($cours_trouve && $cours_actuel): ?>
                <!-- Cours Actuel -->
                <div class="cours-actuel-card">
                    <div class="cours-actuel-header">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <h2>Cours en cours</h2>
                    </div>

                    <div class="cours-info">
                        <div class="info-item">
                            <i class="fas fa-book"></i>
                            <span><strong>Matière:</strong> <?php echo htmlspecialchars($cours_actuel['matiere_nom']); ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-graduation-cap"></i>
                            <span><strong>Classe:</strong> <?php echo htmlspecialchars($cours_actuel['niveau_code'] . ' ' . $cours_actuel['filiere_nom']); ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-clock"></i>
                            <span><strong>Horaire:</strong> <?php echo $cours_actuel['creneau']['nom']; ?></span>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-users"></i>
                            <span><strong>Étudiants:</strong> <?php echo count($cours_actuel['etudiants']); ?></span>
                        </div>
                    </div>

                    <!-- Students Table -->
                    <form method="POST" action="enregistrer_presence.php" id="presenceForm">
                        <input type="hidden" name="matiere_id" value="<?php echo $cours_actuel['matiere_id']; ?>">
                        
                        <!-- Envoi de la liste complète des étudiants -->
                        <?php foreach ($cours_actuel['etudiants'] as $etudiant): ?>
                            <input type="hidden" name="etudiants[]" value="<?php echo $etudiant['id']; ?>">
                        <?php endforeach; ?>

                        <div class="students-table">
                            <div class="table-header">
                                <h3><i class="fas fa-users"></i> Liste des étudiants</h3>
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" id="searchStudent" placeholder="Rechercher un étudiant...">
                                </div>
                            </div>

                            <table>
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">
                                            <div class="checkbox-wrapper">
                                                <input type="checkbox" class="custom-checkbox" id="selectAll">
                                            </div>
                                        </th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th style="text-align: center;">Présent</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsTableBody">
                                    <?php foreach ($cours_actuel['etudiants'] as $etudiant): ?>
                                    <tr class="student-row">
                                        <td style="text-align: center;"><?php echo htmlspecialchars($etudiant['nom'][0] . $etudiant['prenom'][0]); ?></td>
                                        <td class="student-nom"><?php echo htmlspecialchars($etudiant['nom']); ?></td>
                                        <td class="student-prenom"><?php echo htmlspecialchars($etudiant['prenom']); ?></td>
                                        <td>
                                            <div class="checkbox-wrapper">
                                                <input type="checkbox" name="presents[]" value="<?php echo $etudiant['id']; ?>" class="custom-checkbox student-checkbox">
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div class="form-actions">
                                <div>
                                    <span id="selectedCount">0</span> / <?php echo count($cours_actuel['etudiants']); ?> étudiants présents
                                </div>
                                <div style="display: flex; gap: 1rem;">
                                    <button type="button" class="btn btn-secondary" onclick="window.location.href='teacher_dashboard.php'">
                                        <i class="fas fa-times"></i>
                                        Annuler
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i>
                                        Enregistrer la présence
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

            <?php elseif ($creneau_actuel !== null): ?>
                <!-- Aucun cours à cette heure -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Aucun cours actuellement</strong>
                        <p style="margin-top: 0.5rem; opacity: 0.8;">
                            Vous n'avez pas de cours prévu pour le créneau actuel 
                            <?php 
                            if ($creneau_actuel !== null && isset($creneaux_horaires[$creneau_actuel])) {
                                echo '(' . $creneaux_horaires[$creneau_actuel]['nom'] . ')';
                            }
                            ?>.
                        </p>
                    </div>
                </div>

            <?php else: ?>
                <!-- Hors créneaux horaires -->
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>Hors des créneaux horaires</strong>
                        <p style="margin-top: 0.5rem; opacity: 0.8;">Il n'y a pas de cours programmé à cette heure.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tous les cours du jour -->
            <?php if (count($cours_disponibles) > 0): ?>
            <div class="cours-list">
                <h3><i class="fas fa-list"></i> Tous vos cours du jour</h3>
                <div class="cours-items">
                    <?php foreach ($cours_disponibles as $cours): ?>
                    <a href="?creneau=<?php echo $cours['creneau_num']; ?>" class="cours-item" style="text-decoration: none; color: inherit;">
                        <div class="cours-item-info">
                            <h4><?php echo htmlspecialchars($cours['matiere_nom']); ?></h4>
                            <p><?php echo htmlspecialchars($cours['niveau_code'] . ' ' . $cours['filiere_nom']); ?></p>
                        </div>
                        <div class="cours-item-meta">
                            <span class="badge badge-primary">
                                <i class="fas fa-clock"></i> <?php echo $cours['creneau']['nom']; ?>
                            </span>
                            <span class="badge badge-success">
                                <i class="fas fa-users"></i> <?php echo $cours['nb_etudiants']; ?> étudiants
                            </span>
                            <?php if ($creneau_actuel === $cours['creneau_num']): ?>
                            <span class="badge" style="background: var(--success-color); color: white;">
                                <i class="fas fa-circle" style="font-size: 0.5rem;"></i> En cours
                            </span>
                            <?php endif; ?>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($total_cours === 0): ?>
            <div class="alert alert-info">
                <i class="fas fa-calendar-times"></i>
                <div>
                    <strong>Aucun cours aujourd'hui</strong>
                    <p style="margin-top: 0.5rem; opacity: 0.8;">Vous n'avez pas de cours programmé pour <?php echo ucfirst($jour_fr); ?>.</p>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        // Mise à jour de l'heure en temps réel
        function updateTime() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            document.getElementById('heure').textContent = `${hours}:${minutes}`;
        }

        setInterval(updateTime, 1000);

        // Select All Checkbox
        const selectAllCheckbox = document.getElementById('selectAll');
        const studentCheckboxes = document.querySelectorAll('.student-checkbox');
        const selectedCountSpan = document.getElementById('selectedCount');

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', function() {
                studentCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateSelectedCount();
            });
        }

        // Update count when individual checkboxes change
        studentCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', updateSelectedCount);
        });

        function updateSelectedCount() {
            const checkedCount = document.querySelectorAll('.student-checkbox:checked').length;
            if (selectedCountSpan) {
                selectedCountSpan.textContent = checkedCount;
            }
            
            // Update select all checkbox state
            if (selectAllCheckbox) {
                selectAllCheckbox.checked = checkedCount === studentCheckboxes.length;
            }
        }

        // Search functionality
        const searchInput = document.getElementById('searchStudent');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('.student-row');
                
                rows.forEach(row => {
                    const nom = row.querySelector('.student-nom').textContent.toLowerCase();
                    const prenom = row.querySelector('.student-prenom').textContent.toLowerCase();
                    
                    if (nom.includes(searchTerm) || prenom.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        // Form submission with confirmation
        const presenceForm = document.getElementById('presenceForm');
        if (presenceForm) {
            presenceForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const checkedCount = document.querySelectorAll('.student-checkbox:checked').length;
                const totalCount = studentCheckboxes.length;
                const absentCount = totalCount - checkedCount;
                
                Swal.fire({
                    title: 'Confirmer l\'enregistrement ?',
                    html: `
                        <div style="text-align: left; padding: 1rem;">
                            <p><strong>Présents:</strong> ${checkedCount} étudiants</p>
                            <p><strong>Absents:</strong> ${absentCount} étudiants</p>
                        </div>
                    `,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#667eea',
                    cancelButtonColor: '#d33',
                    confirmButtonText: '<i class="fas fa-check"></i> Confirmer',
                    cancelButtonText: '<i class="fas fa-times"></i> Annuler'
                }).then((result) => {
                    if (result.isConfirmed) {
                        this.submit();
                    }
                });
            });
        }

        // Initialize count on page load
        updateSelectedCount();

        // Theme Toggle Functionality
        function toggleTheme() {
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            if (body.classList.contains('light-theme')) {
                // Switch to dark theme
                body.classList.remove('light-theme');
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
                themeText.textContent = 'Mode Clair';
                localStorage.setItem('theme', 'dark');
            } else {
                // Switch to light theme
                body.classList.remove('dark-theme');
                body.classList.add('light-theme');
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
                themeText.textContent = 'Mode Sombre';
                localStorage.setItem('theme', 'light');
            }
        }

        // Load saved theme on page load
        window.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            if (savedTheme === 'dark') {
                body.classList.remove('light-theme');
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
                themeText.textContent = 'Mode Clair';
            }
        });
    </script>
</body>
</html>
