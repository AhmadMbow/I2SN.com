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

// Emploi du temps du professeur
$emploi_sql = "
    SELECT e.jour, f.nom AS filiere, n.code AS niveau,
           m1.nom AS matiere1, m2.nom AS matiere2, m3.nom AS matiere3, m4.nom AS matiere4
    FROM emplois e
    LEFT JOIN filieres f ON e.filiere_id = f.id
    LEFT JOIN niveaux n ON e.niveau_id = n.id
    LEFT JOIN matieres m1 ON e.creneau1 = m1.id
    LEFT JOIN matieres m2 ON e.creneau2 = m2.id
    LEFT JOIN matieres m3 ON e.creneau3 = m3.id
    LEFT JOIN matieres m4 ON e.creneau4 = m4.id
    WHERE e.creneau1 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau2 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau3 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau4 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
    ORDER BY
        CASE e.jour
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
            WHEN 'Dimanche' THEN 7
        END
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
</head>
<body>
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
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="#notes" class="nav-item" onclick="showSection('notes')">
                <i class="fas fa-clipboard-list"></i>
                <span>Gestion des Notes</span>
            </a>
            <a href="#presence" class="nav-item" onclick="showSection('presence')">
                <i class="fas fa-user-check"></i>
                <span>Présences</span>
            </a>
            <a href="#emploi" class="nav-item" onclick="showSection('emploi')">
                <i class="fas fa-calendar-alt"></i>
                <span>Emploi du Temps</span>
            </a>
            <a href="#messages" class="nav-item" onclick="showSection('messages')">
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
                <button class="btn btn-primary" onclick="openModal('addNoteModal')">
                    <i class="fas fa-plus"></i> Nouvelle Note
                </button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Matière</th>
                            <th>Filière</th>
                            <th>Niveau</th>
                            <th>Semestre</th>
                            <th>Note</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($notes)): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>Aucune note saisie</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($notes as $note): ?>
                                <tr>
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
                <h2><i class="fas fa-calendar-alt"></i> Mon Emploi du Temps</h2>
            </div>

            <?php if (empty($emplois_prof)): ?>
                <div class="empty-state-large">
                    <i class="fas fa-calendar-times"></i>
                    <h3>Aucun cours programmé</h3>
                    <p>Votre emploi du temps est vide pour le moment</p>
                </div>
            <?php else: ?>
                <div class="emploi-container">
                    <?php foreach ($emplois_prof as $emploi): ?>
                        <div class="emploi-card">
                            <div class="emploi-header">
                                <h3><i class="fas fa-calendar-day"></i> <?= htmlspecialchars($emploi['jour']) ?></h3>
                                <div class="emploi-info">
                                    <span class="badge badge-primary"><?= htmlspecialchars($emploi['filiere']) ?></span>
                                    <span class="badge badge-success"><?= htmlspecialchars($emploi['niveau']) ?></span>
                                </div>
                            </div>
                            <div class="emploi-slots">
                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                    <?php $matiere = $emploi["matiere$i"] ?? null; ?>
                                    <div class="time-slot <?= $matiere ? 'has-course' : 'empty-slot' ?>">
                                        <div class="slot-time">
                                            <?php
                                            $heures = ['8h-10h', '10h-12h', '14h-16h', '16h-18h'];
                                            echo $heures[$i-1];
                                            ?>
                                        </div>
                                        <div class="slot-content">
                                            <?php if ($matiere): ?>
                                                <i class="fas fa-book"></i>
                                                <span><?= htmlspecialchars($matiere) ?></span>
                                            <?php else: ?>
                                                <span class="empty-text">Libre</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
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
    </script>
</body>
</html>
