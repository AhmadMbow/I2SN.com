<?php
session_start();
require 'config.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'secretary'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Récupérer infos utilisateur
$stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Gestion des filtres
$filiereFilter = $_GET['filiere'] ?? '';
$niveauFilter = isset($_GET['niveau']) && is_numeric($_GET['niveau']) ? (int)$_GET['niveau'] : '';
$jourFilter = $_GET['jour'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Gestion de la suppression
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM emplois WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $_SESSION['success_message'] = "Emploi supprimé avec succès !";
    header("Location: gerer_emplois.php");
    exit;
}

// Charger les données
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$matieres_assoc = [];
foreach ($matieres as $m) {
    $matieres_assoc[$m['id']] = $m['nom'];
}

$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$filieres_assoc = [];
foreach ($filieres as $f) {
    $filieres_assoc[$f['id']] = $f['nom'];
}

$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Construire la requête avec filtres
$sql = "
    SELECT e.*, f.nom AS filiere_nom, n.code AS niveau_code
    FROM emplois e
    LEFT JOIN filieres f ON e.filiere_id = f.id
    LEFT JOIN niveaux n ON e.niveau_id = n.id
    WHERE 1=1
";

$params = [];

if ($filiereFilter !== '') {
    $sql .= " AND e.filiere_id = :filiere";
    $params['filiere'] = $filiereFilter;
}

if ($niveauFilter !== '') {
    $sql .= " AND e.niveau_id = :niveau";
    $params['niveau'] = $niveauFilter;
}

if ($jourFilter !== '') {
    $sql .= " AND e.jour = :jour";
    $params['jour'] = $jourFilter;
}

$sql .= "
    ORDER BY f.nom, n.code,
    CASE e.jour
        WHEN 'lundi' THEN 1
        WHEN 'mardi' THEN 2
        WHEN 'mercredi' THEN 3
        WHEN 'jeudi' THEN 4
        WHEN 'vendredi' THEN 5
        WHEN 'samedi' THEN 6
        WHEN 'dimanche' THEN 7
        ELSE 8
    END
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$emplois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats = [
    'total_emplois' => count($emplois),
    'filieres' => count(array_unique(array_column($emplois, 'filiere_id'))),
    'niveaux' => count(array_unique(array_column($emplois, 'niveau_id'))),
    'matieres' => count($matieres)
];

// Calculer les créneaux occupés
$creneaux_occupes = 0;
$creneaux_total = 0;
foreach ($emplois as $emp) {
    for ($i = 1; $i <= 4; $i++) {
        $creneaux_total++;
        if ((int)$emp["creneau$i"] > 0) {
            $creneaux_occupes++;
        }
    }
}
$taux_occupation = $creneaux_total > 0 ? round(($creneaux_occupes / $creneaux_total) * 100, 1) : 0;

$jours_semaine = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Emplois du Temps - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="gerer_emplois_modern.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.webp" alt="Logo I2SN" class="sidebar-logo">
            <h3>I2SN School</h3>
        </div>
        
        <nav class="sidebar-nav">
            <a href="<?= $user_role === 'admin' ? 'admin_dashboard.php' : 'secretary_dashboard.php' ?>" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Tableau de Bord</span>
            </a>
            <a href="gerer_emplois.php" class="nav-item active">
                <i class="fas fa-calendar-alt"></i>
                <span>Emplois du Temps</span>
            </a>
            <a href="gerer_personnes.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Gestion Personnes</span>
            </a>
            <a href="gerer_notes.php" class="nav-item">
                <i class="fas fa-graduation-cap"></i>
                <span>Gestion Notes</span>
            </a>
            <a href="gerer_annonces.php" class="nav-item">
                <i class="fas fa-bullhorn"></i>
                <span>Annonces</span>
            </a>
            <a href="logout.php" class="nav-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="top-header">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <h1 id="page-title">Gestion des Emplois du Temps</h1>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <span><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
            </div>
        </header>

        <!-- Success Message -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['total_emplois'] ?></h3>
                    <p>Emplois du Temps</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['filieres'] ?></h3>
                    <p>Filières</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $stats['niveaux'] ?></h3>
                    <p>Niveaux</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $taux_occupation ?>%</h3>
                    <p>Taux d'Occupation</p>
                </div>
            </div>
        </div>

        <!-- Filters & Actions -->
        <div class="filters-section">
            <div class="filters-left">
                <form method="GET" class="filters-form" id="filtersForm">
                    <div class="filter-group">
                        <label><i class="fas fa-graduation-cap"></i> Filière</label>
                        <select name="filiere" onchange="submitFilters()">
                            <option value="">Toutes les filières</option>
                            <?php foreach ($filieres as $f): ?>
                                <option value="<?= $f['id'] ?>" <?= $filiereFilter == $f['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($f['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-layer-group"></i> Niveau</label>
                        <select name="niveau" onchange="submitFilters()">
                            <option value="">Tous les niveaux</option>
                            <?php foreach ($niveaux as $n): ?>
                                <option value="<?= $n['id'] ?>" <?= $niveauFilter == $n['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($n['code']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-day"></i> Jour</label>
                        <select name="jour" onchange="submitFilters()">
                            <option value="">Tous les jours</option>
                            <?php foreach ($jours_semaine as $jour): ?>
                                <option value="<?= $jour ?>" <?= strtolower($jourFilter) === $jour ? 'selected' : '' ?>>
                                    <?= ucfirst($jour) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($filiereFilter || $niveauFilter || $jourFilter): ?>
                        <button type="button" class="btn-reset" onclick="resetFilters()">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </button>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="filters-right">
                <a href="ajouter_emploi.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter un Emploi
                </a>
                <button class="btn btn-secondary" onclick="toggleView()">
                    <i class="fas fa-table"></i> <span id="viewToggleText">Vue Calendrier</span>
                </button>
                <button class="btn btn-export" onclick="exportSchedule()">
                    <i class="fas fa-file-export"></i> Exporter
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="table-container" id="tableView">
            <div class="section-card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Liste des Emplois du Temps</h3>
                    <span class="badge badge-primary"><?= count($emplois) ?> emploi(s)</span>
                </div>
                
                <div class="table-responsive">
                    <?php if (empty($emplois)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>Aucun emploi du temps</h3>
                            <p>Aucun emploi du temps ne correspond à vos critères de recherche.</p>
                            <a href="ajouter_emploi.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Créer le premier emploi
                            </a>
                        </div>
                    <?php else: ?>
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-graduation-cap"></i> Filière</th>
                                    <th><i class="fas fa-layer-group"></i> Niveau</th>
                                    <th><i class="fas fa-calendar-day"></i> Jour</th>
                                    <th class="time-slot">8h - 10h</th>
                                    <th class="time-slot">10h - 12h</th>
                                    <th class="time-slot">14h - 16h</th>
                                    <th class="time-slot">16h - 18h</th>
                                    <th class="actions-col"><i class="fas fa-cog"></i> Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emplois as $emploi): ?>
                                    <tr class="table-row-animated">
                                        <td>
                                            <div class="filiere-badge">
                                                <?= htmlspecialchars($emploi['filiere_nom'] ?? 'Inconnu') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="niveau-badge">
                                                <?= htmlspecialchars($emploi['niveau_code'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="jour-badge">
                                                <i class="fas fa-calendar-day"></i>
                                                <?= htmlspecialchars(ucfirst($emploi['jour'])) ?>
                                            </span>
                                        </td>
                                        
                                        <?php for ($i = 1; $i <= 4; $i++): ?>
                                            <?php $matiere_id = (int)$emploi["creneau$i"]; ?>
                                            <td>
                                                <?php if ($matiere_id > 0): ?>
                                                    <span class="matiere-pill">
                                                        <i class="fas fa-book"></i>
                                                        <?= htmlspecialchars($matieres_assoc[$matiere_id] ?? 'Inconnu') ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="empty-slot">
                                                        <i class="fas fa-minus"></i> Libre
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endfor; ?>
                                        
                                        <td>
                                            <div class="action-buttons">
                                                <a href="modifier_emploi.php?id=<?= $emploi['id'] ?>" class="btn-action btn-edit" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button onclick="deleteEmploi(<?= $emploi['id'] ?>)" class="btn-action btn-delete" title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <button onclick="duplicateEmploi(<?= $emploi['id'] ?>)" class="btn-action btn-duplicate" title="Dupliquer">
                                                    <i class="fas fa-copy"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Calendar View (Hidden by default) -->
        <div class="calendar-view" id="calendarView" style="display: none;">
            <div class="section-card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-week"></i> Vue Calendrier</h3>
                </div>
                
                <div class="calendar-grid">
                    <?php
                    // Grouper par filière et niveau
                    $emplois_grouped = [];
                    foreach ($emplois as $emploi) {
                        $key = $emploi['filiere_id'] . '_' . $emploi['niveau_id'];
                        if (!isset($emplois_grouped[$key])) {
                            $emplois_grouped[$key] = [
                                'filiere' => $emploi['filiere_nom'],
                                'niveau' => $emploi['niveau_code'],
                                'jours' => []
                            ];
                        }
                        $emplois_grouped[$key]['jours'][strtolower($emploi['jour'])] = $emploi;
                    }
                    ?>
                    
                    <?php foreach ($emplois_grouped as $group): ?>
                        <div class="calendar-card">
                            <div class="calendar-header">
                                <h4><?= htmlspecialchars($group['filiere']) ?></h4>
                                <span class="badge badge-info"><?= htmlspecialchars($group['niveau']) ?></span>
                            </div>
                            
                            <div class="calendar-body">
                                <?php foreach ($jours_semaine as $jour): ?>
                                    <div class="calendar-day">
                                        <div class="day-name"><?= ucfirst($jour) ?></div>
                                        <?php if (isset($group['jours'][$jour])): ?>
                                            <?php $emploi = $group['jours'][$jour]; ?>
                                            <div class="day-schedule">
                                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                                    <?php $matiere_id = (int)$emploi["creneau$i"]; ?>
                                                    <?php if ($matiere_id > 0): ?>
                                                        <div class="schedule-item">
                                                            <div class="time"><?= ['8h-10h', '10h-12h', '14h-16h', '16h-18h'][$i-1] ?></div>
                                                            <div class="subject"><?= htmlspecialchars($matieres_assoc[$matiere_id] ?? 'Inconnu') ?></div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="day-empty">
                                                <i class="fas fa-moon"></i> Repos
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="gerer_emplois.js"></script>
</body>
</html>
