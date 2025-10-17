<?php
session_start();
require 'config.php';

// Vérification de la session et du rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: Etudiants.php');
    exit;
}

$professeur_id = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Récupérer infos du professeur
$stmt = $pdo->prepare("SELECT prenom, nom, email FROM users WHERE id = :id");
$stmt->execute(['id' => $professeur_id]);
$professeur = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$professeur) die("Professeur introuvable.");

// Récupérer les données de base
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$semestres = $pdo->query("SELECT id, nom FROM semestres ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer matières du professeur
$stmt = $pdo->prepare("
    SELECT m.id, m.nom, f.nom AS filiere, n.code AS niveau 
    FROM matieres m 
    JOIN prof_matieres pm ON m.id = pm.matiere_id 
    JOIN filieres f ON m.filiere_id = f.id
    JOIN niveaux n ON m.niveau_id = n.id
    WHERE pm.professeur_id = :professeur_id
    ORDER BY f.nom, n.code, m.nom
");
$stmt->execute(['professeur_id' => $professeur_id]);
$matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtres
$filiere_id = $_POST['filiere_id'] ?? $_GET['filiere_id'] ?? 0;
$niveau_id = $_POST['niveau_id'] ?? $_GET['niveau_id'] ?? 0;

// Récupérer étudiants selon filtre
$etudiants = [];
if ($filiere_id && $niveau_id) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom, f.nom AS filiere, n.code AS niveau
        FROM users u
        JOIN etudiants e ON u.id = e.user_id
        JOIN filieres f ON e.filiere_id = f.id
        JOIN niveaux n ON e.niveau_id = n.id
        WHERE u.role = 'student' AND f.id = :filiere_id AND n.id = :niveau_id
        ORDER BY u.nom, u.prenom
    ");
    $stmt->execute(['filiere_id' => $filiere_id, 'niveau_id' => $niveau_id]);
    $etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement ajout/modification de note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_note') {
    $note_id = intval($_POST['note_id'] ?? 0);
    $etudiant_id = intval($_POST['etudiant_id']);
    $matiere_id = intval($_POST['matiere_id']);
    $note_saisie = floatval($_POST['note']);
    $semestre_id = intval($_POST['semestre_id']);

    // Vérifier autorisation
    $stmtCheck = $pdo->prepare("
        SELECT COUNT(*) FROM prof_matieres 
        WHERE matiere_id = :matiere_id AND professeur_id = :prof_id
    ");
    $stmtCheck->execute(['matiere_id' => $matiere_id, 'prof_id' => $professeur_id]);

    if ($stmtCheck->fetchColumn() == 0) {
        $message = "Vous n'êtes pas autorisé à gérer cette matière.";
        $messageType = 'error';
    } else {
        // Compter absences
        $stmtAbs = $pdo->prepare("
            SELECT COUNT(*) FROM presences 
            WHERE etudiant_id = :etudiant_id 
              AND matiere_id = :matiere_id 
              AND statut = 'absent'
        ");
        $stmtAbs->execute(['etudiant_id' => $etudiant_id, 'matiere_id' => $matiere_id]);
        $nombreAbsences = $stmtAbs->fetchColumn();

        $note_finale = ($nombreAbsences >= 3) ? 0 : $note_saisie;

        if ($note_id > 0) {
            // Modification
            $stmt = $pdo->prepare("
                UPDATE notes 
                SET note = :note 
                WHERE id = :id
            ");
            $stmt->execute(['note' => $note_finale, 'id' => $note_id]);
            $message = ($nombreAbsences >= 3) 
                ? "Note mise à jour à 0 (3 absences ou plus détectées)." 
                : "Note modifiée avec succès.";
            $messageType = 'success';
        } else {
            // Vérifier doublon
            $stmtDup = $pdo->prepare("
                SELECT id FROM notes 
                WHERE etudiant_id = :etudiant_id 
                  AND matiere_id = :matiere_id 
                  AND semestre_id = :semestre_id
            ");
            $stmtDup->execute([
                'etudiant_id' => $etudiant_id,
                'matiere_id' => $matiere_id,
                'semestre_id' => $semestre_id
            ]);

            if ($stmtDup->rowCount() > 0) {
                $message = "Une note existe déjà pour cet étudiant, cette matière et ce semestre.";
                $messageType = 'error';
            } else {
                // Insertion
                $stmt = $pdo->prepare("
                    INSERT INTO notes (etudiant_id, matiere_id, note, semestre_id) 
                    VALUES (:etudiant_id, :matiere_id, :note, :semestre_id)
                ");
                $stmt->execute([
                    'etudiant_id' => $etudiant_id,
                    'matiere_id' => $matiere_id,
                    'note' => $note_finale,
                    'semestre_id' => $semestre_id
                ]);
                $message = ($nombreAbsences >= 3) 
                    ? "Note ajoutée à 0 (3 absences ou plus détectées)." 
                    : "Note ajoutée avec succès.";
                $messageType = 'success';
            }
        }
    }
}

// Suppression d'une note
if (isset($_GET['delete_note'])) {
    $id_sup = intval($_GET['delete_note']);
    $stmt = $pdo->prepare("
        SELECT n.matiere_id FROM notes n
        JOIN prof_matieres pm ON n.matiere_id = pm.matiere_id
        WHERE n.id = :id AND pm.professeur_id = :prof_id
    ");
    $stmt->execute(['id' => $id_sup, 'prof_id' => $professeur_id]);
    
    if ($stmt->rowCount() > 0) {
        $pdo->prepare("DELETE FROM notes WHERE id = :id")->execute(['id' => $id_sup]);
        $message = "Note supprimée avec succès.";
        $messageType = 'success';
    } else {
        $message = "Vous n'êtes pas autorisé à supprimer cette note.";
        $messageType = 'error';
    }
    header('Location: teacher_dashboard.php?msg=' . urlencode($message) . '&type=' . $messageType);
    exit;
}

// Récupération note à modifier
$note_a_modifier = null;
if (isset($_GET['edit_note'])) {
    $id_mod = intval($_GET['edit_note']);
    $stmt = $pdo->prepare("
        SELECT n.*, u.nom, u.prenom, e.filiere_id, e.niveau_id
        FROM notes n
        JOIN users u ON n.etudiant_id = u.id
        JOIN etudiants e ON u.id = e.user_id
        WHERE n.id = :id
    ");
    $stmt->execute(['id' => $id_mod]);
    $note_a_modifier = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($note_a_modifier) {
        $filiere_id = $note_a_modifier['filiere_id'];
        $niveau_id = $note_a_modifier['niveau_id'];
    }
}

// Liste des notes du professeur
$stmt = $pdo->prepare("
    SELECT n.id, u.nom, u.prenom, m.nom AS matiere, n.note, s.nom AS semestre, 
           n.date_saisie, f.nom AS filiere, niv.code AS niveau
    FROM notes n
    JOIN users u ON n.etudiant_id = u.id
    JOIN matieres m ON n.matiere_id = m.id
    JOIN semestres s ON n.semestre_id = s.id
    JOIN etudiants e ON u.id = e.user_id
    JOIN filieres f ON e.filiere_id = f.id
    JOIN niveaux niv ON e.niveau_id = niv.id
    JOIN prof_matieres pm ON n.matiere_id = pm.matiere_id
    WHERE pm.professeur_id = :prof_id
    ORDER BY n.date_saisie DESC, u.nom
");
$stmt->execute(['prof_id' => $professeur_id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_total_notes = count($notes);
$stats_matieres = count($matieres);
$stats_etudiants = $pdo->prepare("
    SELECT COUNT(DISTINCT n.etudiant_id) 
    FROM notes n
    JOIN prof_matieres pm ON n.matiere_id = pm.matiere_id
    WHERE pm.professeur_id = :prof_id
");
$stats_etudiants->execute(['prof_id' => $professeur_id]);
$stats_total_etudiants = $stats_etudiants->fetchColumn();

// Emploi du temps du professeur avec la nouvelle structure
$emploi_sql = "
    SELECT 
        ec.id,
        ec.jour,
        ec.heure_debut,
        ec.heure_fin,
        ec.salle,
        ec.type_cours,
        ec.couleur,
        m.nom AS matiere_nom,
        f.nom AS filiere_nom,
        n.code AS niveau_code,
        s.nom AS semestre_nom
    FROM emplois_creneaux ec
    LEFT JOIN matieres m ON ec.matiere_id = m.id
    LEFT JOIN filieres f ON ec.filiere_id = f.id
    LEFT JOIN niveaux n ON ec.niveau_id = n.id
    LEFT JOIN semestres s ON ec.semestre_id = s.id
    WHERE ec.professeur_id = :prof_id
    ORDER BY
        CASE ec.jour
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
            WHEN 'Dimanche' THEN 7
        END,
        ec.heure_debut
";
$stmt = $pdo->prepare($emploi_sql);
$stmt->execute(['prof_id' => $professeur_id]);
$emplois_prof = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Messages GET
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $messageType = $_GET['type'] ?? 'success';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Professeur - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="teacher_dashboard.css">
    <link rel="stylesheet" href="teacher_dashboard_emploi_modern.css">
</head>
<body class="light-theme">
    <!-- Theme Toggle Button -->
    <div class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
        <i class="fas fa-moon" id="themeIcon"></i>
        <span id="themeText">Mode Sombre</span>
    </div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.webp" alt="I2SN Logo" class="sidebar-logo">
            <h2>I2SN Professeur</h2>
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard'); return false;">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="#notes" class="nav-item" onclick="showSection('notes'); return false;">
                <i class="fas fa-clipboard-list"></i>
                <span>Gestion des Notes</span>
            </a>
            <a href="presence_liste.php" class="nav-item">
                <i class="fas fa-user-check"></i>
                <span>Liste de Présence</span>
            </a>
            <a href="#emploi" class="nav-item" onclick="showSection('emploi'); return false;">
                <i class="fas fa-calendar-alt"></i>
                <span>Emploi du Temps</span>
            </a>
            <a href="#messages" class="nav-item" onclick="showSection('messages'); return false;">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <span class="badge">Nouveau</span>
            </a>
            <a href="change_password.php" class="nav-item">
                <i class="fas fa-lock"></i>
                <span>Mot de passe</span>
            </a>
            <a href="logout.php" class="nav-item nav-logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <header class="top-header">
            <div class="header-left">
                <button class="mobile-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 id="page-title">Dashboard Professeur</h1>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($professeur['prenom'] . ' ' . $professeur['nom']) ?></span>
                        <span class="user-role">Professeur</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
                <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <!-- Dashboard Section -->
        <div id="dashboard-section" class="content-section active">
            <div class="welcome-card">
                <div class="welcome-content">
                    <h2>👋 Bienvenue, <?= htmlspecialchars($professeur['prenom']) ?> !</h2>
                    <p>Gérez vos notes, présences et communiquez avec vos étudiants</p>
                </div>
                <div class="welcome-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card stat-blue">
                    <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_matieres ?></h3>
                        <p>Matières enseignées</p>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_total_etudiants ?></h3>
                        <p>Étudiants notés</p>
                    </div>
                </div>

                <div class="stat-card stat-purple">
                    <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_total_notes ?></h3>
                        <p>Notes saisies</p>
                    </div>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-icon"><i class="fas fa-calendar-week"></i></div>
                    <div class="stat-details">
                        <h3><?= count($emplois_prof) ?></h3>
                        <p>Cours programmés</p>
                    </div>
                </div>
            </div>

            <!-- Mes Matières -->
            <div class="section-card">
                <h2><i class="fas fa-book"></i> Mes Matières</h2>
                <div class="matieres-grid">
                    <?php if (empty($matieres)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Aucune matière assignée</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($matieres as $matiere): ?>
                            <div class="matiere-card">
                                <div class="matiere-icon">
                                    <i class="fas fa-book-open"></i>
                                </div>
                                <div class="matiere-info">
                                    <h3><?= htmlspecialchars($matiere['nom']) ?></h3>
                                    <p>
                                        <span class="badge badge-primary"><?= htmlspecialchars($matiere['filiere']) ?></span>
                                        <span class="badge badge-success"><?= htmlspecialchars($matiere['niveau']) ?></span>
                                    </p>
                                </div>
                                <a href="presence_liste.php?matiere_id=<?= $matiere['id'] ?>" class="btn-icon btn-action" title="Gérer présences">
                                    <i class="fas fa-user-check"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actions Rapides -->
            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Actions Rapides</h2>
                <div class="action-buttons">
                    <button onclick="showSection('notes')" class="action-btn btn-blue">
                        <i class="fas fa-plus"></i> Ajouter une Note
                    </button>
                    <button onclick="showSection('messages')" class="action-btn btn-green">
                        <i class="fas fa-paper-plane"></i> Envoyer un Message
                    </button>
                    <button onclick="showSection('emploi')" class="action-btn btn-purple">
                        <i class="fas fa-calendar"></i> Voir mon Emploi
                    </button>
                    <a href="messages_envoyes.php" class="action-btn btn-orange">
                        <i class="fas fa-inbox"></i> Messages Envoyés
                    </a>
                </div>
            </div>
        </div>

        <!-- Notes Section -->
        <div id="notes-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-clipboard-list"></i> Gestion des Notes</h2>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="exportNotes()">
                        <i class="fas fa-file-export"></i> Exporter
                    </button>
                    <button class="btn btn-primary" onclick="openModal('addNoteModal')">
                        <i class="fas fa-plus"></i> Nouvelle Note
                    </button>
                </div>
            </div>

            <!-- Statistiques des notes -->
            <div class="stats-grid stats-grid-4">
                <?php
                $total_notes = count($notes);
                $moyenne_generale = $total_notes > 0 ? array_sum(array_column($notes, 'note')) / $total_notes : 0;
                $notes_reussies = count(array_filter($notes, function($n) { return $n['note'] >= 10; }));
                $taux_reussite = $total_notes > 0 ? ($notes_reussies / $total_notes) * 100 : 0;
                $notes_excellentes = count(array_filter($notes, function($n) { return $n['note'] >= 16; }));
                ?>
                
                <div class="stat-card stat-blue">
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $total_notes ?></h3>
                        <p>Notes saisies</p>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= number_format($moyenne_generale, 2) ?>/20</h3>
                        <p>Moyenne générale</p>
                    </div>
                </div>

                <div class="stat-card stat-purple">
                    <div class="stat-icon">
                        <i class="fas fa-percentage"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= number_format($taux_reussite, 1) ?>%</h3>
                        <p>Taux de réussite</p>
                    </div>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-icon">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= $notes_excellentes ?></h3>
                        <p>Notes ≥ 16/20</p>
                    </div>
                </div>
            </div>

            <!-- Filtres avancés -->
            <div class="filters-container">
                <div class="filters-row">
                    <div class="filter-group">
                        <label><i class="fas fa-search"></i> Rechercher</label>
                        <input type="text" id="searchNotes" class="filter-input" placeholder="Nom, prénom, matière...">
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-book"></i> Matière</label>
                        <select id="filterMatiere" class="filter-select" onchange="applyFilters()">
                            <option value="">Toutes les matières</option>
                            <?php 
                            $matieres_uniques = array_unique(array_column($notes, 'matiere'));
                            foreach ($matieres_uniques as $mat): ?>
                                <option value="<?= htmlspecialchars($mat) ?>"><?= htmlspecialchars($mat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-graduation-cap"></i> Filière</label>
                        <select id="filterFiliere" class="filter-select" onchange="applyFilters()">
                            <option value="">Toutes les filières</option>
                            <?php 
                            $filieres_uniques = array_unique(array_column($notes, 'filiere'));
                            foreach ($filieres_uniques as $fil): ?>
                                <option value="<?= htmlspecialchars($fil) ?>"><?= htmlspecialchars($fil) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-layer-group"></i> Niveau</label>
                        <select id="filterNiveau" class="filter-select" onchange="applyFilters()">
                            <option value="">Tous les niveaux</option>
                            <?php 
                            $niveaux_uniques = array_unique(array_column($notes, 'niveau'));
                            foreach ($niveaux_uniques as $niv): ?>
                                <option value="<?= htmlspecialchars($niv) ?>"><?= htmlspecialchars($niv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-filter"></i> Résultat</label>
                        <select id="filterResultat" class="filter-select" onchange="applyFilters()">
                            <option value="">Tous</option>
                            <option value="excellent">Excellent (≥16)</option>
                            <option value="bien">Bien (14-15.99)</option>
                            <option value="assez-bien">Assez bien (12-13.99)</option>
                            <option value="passable">Passable (10-11.99)</option>
                            <option value="echec">Échec (<10)</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-sort"></i> Trier par</label>
                        <select id="sortNotes" class="filter-select" onchange="applySorting()">
                            <option value="date-desc">Date (récente)</option>
                            <option value="date-asc">Date (ancienne)</option>
                            <option value="note-desc">Note (haute)</option>
                            <option value="note-asc">Note (basse)</option>
                            <option value="nom-asc">Nom (A-Z)</option>
                            <option value="nom-desc">Nom (Z-A)</option>
                        </select>
                    </div>
                </div>

                <div class="filters-actions">
                    <button class="btn btn-sm btn-secondary" onclick="resetFilters()">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                    <div class="view-toggle">
                        <button class="view-btn active" onclick="switchView('table')" data-view="table">
                            <i class="fas fa-table"></i>
                        </button>
                        <button class="view-btn" onclick="switchView('cards')" data-view="cards">
                            <i class="fas fa-th-large"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Vue Tableau -->
            <div id="tableView" class="view-container active">
                <div class="table-container">
                    <table class="data-table" id="notesTable">
                        <thead>
                            <tr>
                                <th>Étudiant</th>
                                <th>Matière</th>
                                <th>Filière</th>
                                <th>Niveau</th>
                                <th>Semestre</th>
                                <th>Note</th>
                                <th>Appréciation</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="notesTableBody">
                            <?php if (empty($notes)): ?>
                                <tr>
                                    <td colspan="9" class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Aucune note saisie</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($notes as $note): 
                                    $appreciation = '';
                                    $appreciation_class = '';
                                    if ($note['note'] >= 16) {
                                        $appreciation = 'Excellent';
                                        $appreciation_class = 'badge-success';
                                    } elseif ($note['note'] >= 14) {
                                        $appreciation = 'Bien';
                                        $appreciation_class = 'badge-primary';
                                    } elseif ($note['note'] >= 12) {
                                        $appreciation = 'Assez bien';
                                        $appreciation_class = 'badge-info';
                                    } elseif ($note['note'] >= 10) {
                                        $appreciation = 'Passable';
                                        $appreciation_class = 'badge-warning';
                                    } else {
                                        $appreciation = 'Insuffisant';
                                        $appreciation_class = 'badge-danger';
                                    }
                                ?>
                                    <tr class="note-row" 
                                        data-nom="<?= strtolower($note['nom'] . ' ' . $note['prenom']) ?>"
                                        data-matiere="<?= strtolower($note['matiere']) ?>"
                                        data-filiere="<?= strtolower($note['filiere']) ?>"
                                        data-niveau="<?= strtolower($note['niveau']) ?>"
                                        data-note="<?= $note['note'] ?>"
                                        data-date="<?= $note['date_saisie'] ?>">
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar-small">
                                                    <?= strtoupper(substr($note['prenom'], 0, 1) . substr($note['nom'], 0, 1)) ?>
                                                </div>
                                                <span><?= htmlspecialchars($note['prenom'] . ' ' . $note['nom']) ?></span>
                                            </div>
                                        </td>
                                        <td><strong><?= htmlspecialchars($note['matiere']) ?></strong></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($note['filiere']) ?></span></td>
                                        <td><span class="badge badge-success"><?= htmlspecialchars($note['niveau']) ?></span></td>
                                        <td><?= htmlspecialchars($note['semestre']) ?></td>
                                        <td>
                                            <span class="note-badge <?= $note['note'] >= 10 ? 'note-success' : 'note-danger' ?>">
                                                <?= number_format($note['note'], 2) ?>/20
                                            </span>
                                        </td>
                                        <td><span class="badge <?= $appreciation_class ?>"><?= $appreciation ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($note['date_saisie'])) ?></td>
                                        <td>
                                            <div class="action-buttons-inline">
                                                <button class="btn-icon btn-edit" title="Modifier" 
                                                        onclick="editNote(<?= $note['id'] ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn-icon btn-delete" title="Supprimer" 
                                                        onclick="deleteNote(<?= $note['id'] ?>, '<?= htmlspecialchars($note['prenom'] . ' ' . $note['nom']) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Vue Cartes -->
            <div id="cardsView" class="view-container">
                <div class="notes-grid">
                    <?php foreach ($notes as $note): 
                        $appreciation = '';
                        $appreciation_class = '';
                        $color_class = '';
                        if ($note['note'] >= 16) {
                            $appreciation = 'Excellent';
                            $appreciation_class = 'badge-success';
                            $color_class = 'card-success';
                        } elseif ($note['note'] >= 14) {
                            $appreciation = 'Bien';
                            $appreciation_class = 'badge-primary';
                            $color_class = 'card-primary';
                        } elseif ($note['note'] >= 12) {
                            $appreciation = 'Assez bien';
                            $appreciation_class = 'badge-info';
                            $color_class = 'card-info';
                        } elseif ($note['note'] >= 10) {
                            $appreciation = 'Passable';
                            $appreciation_class = 'badge-warning';
                            $color_class = 'card-warning';
                        } else {
                            $appreciation = 'Insuffisant';
                            $appreciation_class = 'badge-danger';
                            $color_class = 'card-danger';
                        }
                    ?>
                        <div class="note-card <?= $color_class ?>" 
                             data-nom="<?= strtolower($note['nom'] . ' ' . $note['prenom']) ?>"
                             data-matiere="<?= strtolower($note['matiere']) ?>"
                             data-filiere="<?= strtolower($note['filiere']) ?>"
                             data-niveau="<?= strtolower($note['niveau']) ?>"
                             data-note="<?= $note['note'] ?>"
                             data-date="<?= $note['date_saisie'] ?>">
                            <div class="note-card-header">
                                <div class="note-card-avatar">
                                    <?= strtoupper(substr($note['prenom'], 0, 1) . substr($note['nom'], 0, 1)) ?>
                                </div>
                                <div class="note-card-info">
                                    <h4><?= htmlspecialchars($note['prenom'] . ' ' . $note['nom']) ?></h4>
                                    <p><?= htmlspecialchars($note['matiere']) ?></p>
                                </div>
                                <div class="note-card-score">
                                    <span class="score-value"><?= number_format($note['note'], 1) ?></span>
                                    <span class="score-max">/20</span>
                                </div>
                            </div>
                            <div class="note-card-body">
                                <div class="note-card-details">
                                    <span class="badge badge-sm badge-primary"><?= htmlspecialchars($note['filiere']) ?></span>
                                    <span class="badge badge-sm badge-success"><?= htmlspecialchars($note['niveau']) ?></span>
                                    <span class="badge badge-sm <?= $appreciation_class ?>"><?= $appreciation ?></span>
                                </div>
                                <div class="note-card-meta">
                                    <span><i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($note['date_saisie'])) ?></span>
                                    <span><i class="fas fa-book"></i> <?= htmlspecialchars($note['semestre']) ?></span>
                                </div>
                            </div>
                            <div class="note-card-actions">
                                <button class="btn-card-action" onclick="editNote(<?= $note['id'] ?>)" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-card-action btn-delete" onclick="deleteNote(<?= $note['id'] ?>, '<?= htmlspecialchars($note['prenom'] . ' ' . $note['nom']) ?>')" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Résultats du filtre -->
            <div class="filter-results" id="filterResults" style="display: none;">
                <p><strong id="resultCount">0</strong> résultat(s) trouvé(s)</p>
            </div>
        </div>

        <!-- Presence Section -->
        <div id="presence-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-user-check"></i> Gestion des Présences</h2>
            </div>

            <div class="cards-grid">
                <?php foreach ($matieres as $matiere): ?>
                    <div class="card card-clickable" onclick="window.location.href='presence_liste.php?matiere_id=<?= $matiere['id'] ?>'">
                        <div class="card-icon"><i class="fas fa-user-check"></i></div>
                        <div class="card-content">
                            <h3><?= htmlspecialchars($matiere['nom']) ?></h3>
                            <p>
                                <span class="badge badge-primary"><?= htmlspecialchars($matiere['filiere']) ?></span>
                                <span class="badge badge-success"><?= htmlspecialchars($matiere['niveau']) ?></span>
                            </p>
                        </div>
                        <div class="card-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Emploi du Temps Section -->
        <div id="emploi-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-calendar-week"></i> Mon Emploi du Temps</h2>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="printSchedule()">
                        <i class="fas fa-print"></i> Imprimer
                    </button>
                    <button class="btn btn-primary" onclick="exportSchedule()">
                        <i class="fas fa-download"></i> Exporter
                    </button>
                </div>
            </div>

            <?php if (empty($emplois_prof)): ?>
                <div class="empty-state-large">
                    <i class="fas fa-calendar-times"></i>
                    <h3>Aucun cours programmé</h3>
                    <p>Votre emploi du temps est vide pour le moment. Les cours qui vous seront assignés apparaîtront automatiquement ici.</p>
                </div>
            <?php else: ?>
                <?php
                // Calculer les statistiques avec la nouvelle structure
                $total_heures = 0;
                $cours_par_jour = [];
                $matieres_uniques = [];
                
                foreach ($emplois_prof as $emploi) {
                    $jour = $emploi['jour'];
                    if (!isset($cours_par_jour[$jour])) {
                        $cours_par_jour[$jour] = 0;
                    }
                    $cours_par_jour[$jour]++;
                    
                    // Calculer la durée en heures
                    $debut = strtotime($emploi['heure_debut']);
                    $fin = strtotime($emploi['heure_fin']);
                    $duree = ($fin - $debut) / 3600; // Convertir en heures
                    $total_heures += $duree;
                    
                    // Ajouter la matière unique
                    if (!in_array($emploi['matiere_nom'], $matieres_uniques)) {
                        $matieres_uniques[] = $emploi['matiere_nom'];
                    }
                }
                
                $nb_jours_cours = count($cours_par_jour);
                $nb_matieres = count($matieres_uniques);
                $charge_moyenne = $nb_jours_cours > 0 ? $total_heures / $nb_jours_cours : 0;
                
                // Obtenir le jour actuel
                $jours_semaine = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
                $jour_actuel = date('N'); // 1 (lundi) à 7 (dimanche)
                $nom_jour_actuel = $jour_actuel <= 6 ? $jours_semaine[$jour_actuel - 1] : '';
                
                // Obtenir l'heure actuelle pour détecter le cours en cours
                $heure_actuelle = date('H:i:00');
                
                // Générer un code couleur unique par matière
                $couleurs_matieres = [];
                $couleurs = [
                    '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', 
                    '#ec4899', '#06b6d4', '#84cc16', '#f97316', '#6366f1'
                ];
                foreach ($matieres_uniques as $idx => $mat) {
                    $couleurs_matieres[$mat] = $couleurs[$idx % count($couleurs)];
                }
                
                // Regrouper les cours par jour
                $cours_par_jour_detail = [];
                foreach ($emplois_prof as $emploi) {
                    $jour = $emploi['jour'];
                    if (!isset($cours_par_jour_detail[$jour])) {
                        $cours_par_jour_detail[$jour] = [];
                    }
                    $cours_par_jour_detail[$jour][] = $emploi;
                }
                ?>
                
                <!-- Statistiques de l'emploi du temps -->
                <div class="stats-grid stats-grid-4">
                    <div class="stat-card stat-blue">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($total_heures, 1) ?>h</h3>
                            <p>Charge hebdomadaire</p>
                        </div>
                    </div>
                    
                    <div class="stat-card stat-green">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-day"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= $nb_jours_cours ?></h3>
                            <p>Jours de cours</p>
                        </div>
                    </div>
                    
                    <div class="stat-card stat-purple">
                        <div class="stat-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= $nb_matieres ?></h3>
                            <p>Matières enseignées</p>
                        </div>
                    </div>
                    
                    <div class="stat-card stat-orange">
                        <div class="stat-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?= number_format($charge_moyenne, 1) ?>h</h3>
                            <p>Moyenne par jour</p>
                        </div>
                    </div>
                </div>

                <!-- Calendrier hebdomadaire moderne -->
                <div class="schedule-modern">
                    <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-calendar-week"></i> Planning hebdomadaire</h3>
                    
                    <!-- Calendrier en grille -->
                    <div class="timetable-container">
                        <div class="timetable-header">
                            <div class="time-column">Horaire</div>
                            <?php foreach ($jours_semaine as $jour): ?>
                                <div class="day-column <?= $jour === $nom_jour_actuel ? 'today-column' : '' ?>">
                                    <?= $jour ?>
                                    <?php if ($jour === $nom_jour_actuel): ?>
                                        <span style="font-size: 0.7rem; display: block; color: rgba(255,255,255,0.8);">Aujourd'hui</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="timetable-body">
                            <?php
                            // Obtenir toutes les heures uniques
                            $heures = [];
                            foreach ($emplois_prof as $emploi) {
                                $key = $emploi['heure_debut'] . '-' . $emploi['heure_fin'];
                                if (!isset($heures[$key])) {
                                    $heures[$key] = [
                                        'debut' => $emploi['heure_debut'],
                                        'fin' => $emploi['heure_fin']
                                    ];
                                }
                            }
                            ksort($heures);
                            
                            // Afficher chaque créneau horaire
                            foreach ($heures as $horaire):
                                $is_current_time = false;
                                if ($nom_jour_actuel) {
                                    $is_current_time = ($heure_actuelle >= $horaire['debut'] && $heure_actuelle < $horaire['fin']);
                                }
                            ?>
                                <div class="timetable-row <?= $is_current_time ? 'current-time-row' : '' ?>">
                                    <div class="timetable-cell time-cell">
                                        <?= substr($horaire['debut'], 0, 5) ?> - <?= substr($horaire['fin'], 0, 5) ?>
                                        <?php if ($is_current_time): ?>
                                            <span class="live-indicator"><i class="fas fa-circle"></i> Maintenant</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php foreach ($jours_semaine as $jour): ?>
                                        <?php
                                        // Trouver le cours pour ce jour et cet horaire
                                        $cours = null;
                                        if (isset($cours_par_jour_detail[$jour])) {
                                            foreach ($cours_par_jour_detail[$jour] as $c) {
                                                if ($c['heure_debut'] === $horaire['debut'] && $c['heure_fin'] === $horaire['fin']) {
                                                    $cours = $c;
                                                    break;
                                                }
                                            }
                                        }
                                        
                                        $is_current_course = ($jour === $nom_jour_actuel && $is_current_time && $cours);
                                        ?>
                                        
                                        <div class="timetable-cell <?= $cours ? 'has-course' : '' ?>">
                                            <?php if ($cours): ?>
                                                <div class="timetable-creneau <?= $is_current_course ? 'current-course' : '' ?>" 
                                                     style="background: <?= $cours['couleur'] ?>;">
                                                    <?php if ($is_current_course): ?>
                                                        <span class="pulse-dot"></span>
                                                    <?php endif; ?>
                                                    <div style="font-weight: 600; margin-bottom: 0.25rem;">
                                                        <?= htmlspecialchars($cours['matiere_nom']) ?>
                                                    </div>
                                                    <div style="font-size: 0.75rem; opacity: 0.9;">
                                                        <i class="fas fa-university"></i> <?= htmlspecialchars($cours['filiere_nom']) ?>
                                                    </div>
                                                    <div style="font-size: 0.75rem; opacity: 0.9;">
                                                        <i class="fas fa-layer-group"></i> <?= htmlspecialchars($cours['niveau_code']) ?>
                                                    </div>
                                                    <div style="font-size: 0.75rem; opacity: 0.9; margin-top: 0.25rem;">
                                                        <i class="fas fa-door-open"></i> <?= htmlspecialchars($cours['salle']) ?>
                                                    </div>
                                                    <div style="font-size: 0.7rem; margin-top: 0.25rem; opacity: 0.8;">
                                                        <?= htmlspecialchars($cours['type_cours']) ?>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="empty-slot">—</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Liste détaillée par jour -->
                <div class="schedule-list-container" style="margin-top: 2rem;">
                    <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-list"></i> Liste détaillée</h3>
                    
                    <?php foreach ($jours_semaine as $jour): ?>
                        <?php
                        if (!isset($cours_par_jour_detail[$jour]) || empty($cours_par_jour_detail[$jour])) {
                            continue;
                        }
                        
                        $is_today = ($jour === $nom_jour_actuel);
                        $cours_du_jour = $cours_par_jour_detail[$jour];
                        
                        // Trier par heure de début
                        usort($cours_du_jour, function($a, $b) {
                            return strcmp($a['heure_debut'], $b['heure_debut']);
                        });
                        ?>
                        
                        <div class="day-list-section <?= $is_today ? 'today-section' : '' ?>">
                            <div class="day-list-header">
                                <h3>
                                    <i class="fas fa-calendar-day"></i>
                                    <?= $jour ?>
                                    <?php if ($is_today): ?>
                                        <span class="today-badge">Aujourd'hui</span>
                                    <?php endif; ?>
                                </h3>
                                <span class="day-count"><?= count($cours_du_jour) ?> cours</span>
                            </div>
                            
                            <div class="courses-timeline">
                                <?php foreach ($cours_du_jour as $cours): ?>
                                    <?php
                                    $is_current_course = ($is_today && $heure_actuelle >= $cours['heure_debut'] && $heure_actuelle < $cours['heure_fin']);
                                    ?>
                                    <div class="timeline-item <?= $is_current_course ? 'current-item' : '' ?>" 
                                         style="--timeline-color: <?= $cours['couleur'] ?>;">
                                        <div class="timeline-marker"></div>
                                        <div class="timeline-content">
                                            <div class="timeline-time">
                                                <i class="fas fa-clock"></i>
                                                <?= substr($cours['heure_debut'], 0, 5) ?> - <?= substr($cours['heure_fin'], 0, 5) ?>
                                                <?php if ($is_current_course): ?>
                                                    <span class="live-badge">
                                                        <i class="fas fa-circle"></i> En cours
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="timeline-course">
                                                <h4><?= htmlspecialchars($cours['matiere_nom']) ?></h4>
                                                <div class="timeline-badges">
                                                    <span class="badge badge-sm badge-primary">
                                                        <i class="fas fa-university"></i> <?= htmlspecialchars($cours['filiere_nom']) ?>
                                                    </span>
                                                    <span class="badge badge-sm badge-success">
                                                        <i class="fas fa-layer-group"></i> <?= htmlspecialchars($cours['niveau_code']) ?>
                                                    </span>
                                                    <span class="badge badge-sm badge-warning">
                                                        <i class="fas fa-door-open"></i> <?= htmlspecialchars($cours['salle']) ?>
                                                    </span>
                                                    <span class="badge badge-sm badge-info">
                                                        <?= htmlspecialchars($cours['type_cours']) ?>
                                                    </span>
                                                    <?php if ($cours['semestre_nom']): ?>
                                                        <span class="badge badge-sm badge-secondary">
                                                            <?= htmlspecialchars($cours['semestre_nom']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Légende des couleurs -->
                <div class="schedule-legend" style="margin-top: 2rem;">
                    <h4><i class="fas fa-palette"></i> Légende des matières</h4>
                    <div class="legend-items">
                        <?php foreach ($matieres_uniques as $matiere): ?>
                            <div class="legend-item">
                                <span class="legend-color" style="background: <?= $couleurs_matieres[$matiere] ?>;"></span>
                                <span class="legend-label"><?= htmlspecialchars($matiere) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Messages Section -->
        <div id="messages-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-envelope"></i> Envoyer un Message</h2>
                <a href="messages_envoyes.php" class="btn btn-secondary">
                    <i class="fas fa-inbox"></i> Messages Envoyés
                </a>
            </div>

            <div class="message-form-card">
                <form method="post" action="envoyer_message.php" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Filière *</label>
                            <select name="filiere_id" required>
                                <option value="">-- Choisir une filière --</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau *</label>
                            <select name="niveau_id" required>
                                <option value="">-- Choisir un niveau --</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Titre du message *</label>
                        <input type="text" name="titre" required placeholder="Ex: Devoir à rendre">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Contenu *</label>
                        <textarea name="contenu" rows="6" required placeholder="Écrivez votre message ici..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-file-pdf"></i> Fichier PDF (facultatif)</label>
                            <input type="file" name="pdf" accept="application/pdf">
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-clock"></i> Durée de validité</label>
                            <select name="duree">
                                <option value="aucune">Pas d'expiration</option>
                                <option value="1j">1 jour</option>
                                <option value="3j">3 jours</option>
                                <option value="7j">1 semaine</option>
                                <option value="30j">1 mois</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Envoyer le Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add/Edit Note Modal -->
    <div id="addNoteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-clipboard-list"></i> <span id="modal-title">Nouvelle Note</span></h2>
                <button class="modal-close" onclick="closeModal('addNoteModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form" id="noteForm">
                <input type="hidden" name="action" value="save_note">
                <input type="hidden" name="note_id" id="note_id" value="">
                <input type="hidden" name="filiere_id" value="<?= $filiere_id ?>">
                <input type="hidden" name="niveau_id" value="<?= $niveau_id ?>">

                <?php if (!$filiere_id || !$niveau_id): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle"></i>
                        <span>Veuillez d'abord sélectionner une filière et un niveau</span>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Filière *</label>
                            <select name="filiere_id_select" id="filiere_select" required onchange="filterChange()">
                                <option value="">-- Choisir --</option>
                                <?php foreach ($filieres as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau *</label>
                            <select name="niveau_id_select" id="niveau_select" required onchange="filterChange()">
                                <option value="">-- Choisir --</option>
                                <?php foreach ($niveaux as $n): ?>
                                    <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($filiere_id && $niveau_id && !empty($etudiants)): ?>
                    <div class="form-group">
                        <label><i class="fas fa-user-graduate"></i> Étudiant *</label>
                        <select name="etudiant_id" id="etudiant_id" required>
                            <option value="">-- Sélectionner un étudiant --</option>
                            <?php foreach ($etudiants as $etudiant): ?>
                                <option value="<?= $etudiant['id'] ?>" <?= (isset($note_a_modifier) && $note_a_modifier['etudiant_id'] == $etudiant['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Matière *</label>
                            <select name="matiere_id" id="matiere_id" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($matieres as $matiere): ?>
                                    <option value="<?= $matiere['id'] ?>" <?= (isset($note_a_modifier) && $note_a_modifier['matiere_id'] == $matiere['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($matiere['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-calendar"></i> Semestre *</label>
                            <select name="semestre_id" id="semestre_id" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach ($semestres as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (isset($note_a_modifier) && $note_a_modifier['semestre_id'] == $s['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($s['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Note (0-20) *</label>
                        <input type="number" name="note" id="note" step="0.01" min="0" max="20" required 
                               value="<?= htmlspecialchars($note_a_modifier['note'] ?? '') ?>" 
                               placeholder="Ex: 15.5">
                        <small>⚠️ Si l'étudiant a 3 absences ou plus, la note sera automatiquement mise à 0</small>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addNoteModal')">Annuler</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <span id="submit-text">Enregistrer</span>
                        </button>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-info-circle"></i>
                        <p>Sélectionnez une filière et un niveau pour voir les étudiants</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('addNoteModal')">Fermer</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Theme Toggle Button -->
    <div class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
        <i class="fas fa-moon" id="themeIcon"></i>
        <span id="themeText">Mode Sombre</span>
    </div>

    <script src="teacher_dashboard.js"></script>
    <script>
        <?php if ($note_a_modifier): ?>
            window.addEventListener('load', function() {
                openModal('addNoteModal');
                document.getElementById('modal-title').textContent = 'Modifier la Note';
                document.getElementById('submit-text').textContent = 'Modifier';
                document.getElementById('note_id').value = <?= $note_a_modifier['id'] ?>;
            });
        <?php endif; ?>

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
                localStorage.setItem('teacher_theme', 'dark');
            } else {
                // Switch to light theme
                body.classList.remove('dark-theme');
                body.classList.add('light-theme');
                themeIcon.classList.remove('fa-sun');
                themeIcon.classList.add('fa-moon');
                themeText.textContent = 'Mode Sombre';
                localStorage.setItem('teacher_theme', 'light');
            }
        }

        // Load saved theme on page load
        window.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('teacher_theme') || 'light';
            const body = document.body;
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            
            if (savedTheme === 'dark') {
                body.classList.remove('light-theme');
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
                themeText.textContent = 'Mode Clair';
            } else {
                body.classList.add('light-theme');
            }
        });
    </script>
</body>
</html>
