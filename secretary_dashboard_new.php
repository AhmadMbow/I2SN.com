<?php
session_start();
require 'config.php';

// Sécurité : accès réservé à la secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

$errors = [];
$success = '';

// ========== GESTION DES ÉTUDIANTS (INSCRIPTION) ==========
if (isset($_POST['add_student'])) {
    $nom = trim($_POST['student_nom']);
    $prenom = trim($_POST['student_prenom']);
    $email = trim($_POST['student_email']);
    $username = trim($_POST['student_username']);
    $password = trim($_POST['student_password']);
    $filiere_id = isset($_POST['student_filiere']) ? intval($_POST['student_filiere']) : 0;
    $niveau_id = isset($_POST['student_niveau']) ? intval($_POST['student_niveau']) : 0;
    
    if (empty($nom) || empty($prenom) || empty($email) || empty($username) || empty($password)) {
        $errors[] = "Tous les champs sont obligatoires pour inscrire un étudiant.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    } else {
        // Vérifier si le username ou email existe déjà
        $check = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
        $check->execute(['username' => $username, 'email' => $email]);
        
        if ($check->rowCount() > 0) {
            $errors[] = "Ce nom d'utilisateur ou email existe déjà.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, username, password, role) 
                                  VALUES (:nom, :prenom, :email, :username, :password, 'student')");
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'username' => $username,
                'password' => $hashed_password
            ]);
            
            $student_id = $pdo->lastInsertId();
            
            // Enregistrer dans la table etudiants si filière et niveau fournis
            if ($filiere_id > 0 && $niveau_id > 0) {
                $stmt_etud = $pdo->prepare("INSERT INTO etudiants (user_id, filiere_id, niveau_id) 
                                            VALUES (:user_id, :filiere_id, :niveau_id)");
                $stmt_etud->execute([
                    'user_id' => $student_id,
                    'filiere_id' => $filiere_id,
                    'niveau_id' => $niveau_id
                ]);
            }
            
            $success = "Étudiant inscrit avec succès !";
        }
    }
}

// ========== GESTION DES ANNONCES ==========
if (isset($_POST['add_annonce'])) {
    $titre = trim($_POST['annonce_titre']);
    $contenu = trim($_POST['annonce_contenu']);
    $type = trim($_POST['annonce_type'] ?? 'info');
    
    if (empty($titre) || empty($contenu)) {
        $errors[] = "Le titre et le contenu de l'annonce sont obligatoires.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu, type, auteur_id) 
                              VALUES (:titre, :contenu, :type, :auteur_id)");
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'type' => $type,
            'auteur_id' => $_SESSION['user_id']
        ]);
        $success = "Annonce ajoutée avec succès !";
    }
}

if (isset($_POST['edit_annonce'])) {
    $annonce_id = intval($_POST['annonce_id']);
    $titre = trim($_POST['edit_annonce_titre']);
    $contenu = trim($_POST['edit_annonce_contenu']);
    $type = trim($_POST['edit_annonce_type'] ?? 'info');
    
    if (empty($titre) || empty($contenu)) {
        $errors[] = "Le titre et le contenu sont obligatoires.";
    } else {
        $stmt = $pdo->prepare("UPDATE annonces SET titre = :titre, contenu = :contenu, type = :type 
                              WHERE id = :id");
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'type' => $type,
            'id' => $annonce_id
        ]);
        $success = "Annonce modifiée avec succès !";
    }
}

if (isset($_GET['delete_annonce'])) {
    $annonce_id = intval($_GET['delete_annonce']);
    $pdo->prepare("DELETE FROM annonces WHERE id = :id")->execute(['id' => $annonce_id]);
    header('Location: secretary_dashboard_new.php?success=' . urlencode("Annonce supprimée."));
    exit;
}

// ========== SUPPRESSIONS ÉTUDIANTS ==========
if (isset($_GET['delete_student'])) {
    $student_id = intval($_GET['delete_student']);
    // Supprimer d'abord de la table etudiants
    $pdo->prepare("DELETE FROM etudiants WHERE user_id = :id")->execute(['id' => $student_id]);
    // Puis de la table users
    $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'student'")->execute(['id' => $student_id]);
    header('Location: secretary_dashboard_new.php?success=' . urlencode("Étudiant supprimé."));
    exit;
}

// ========== RÉCUPÉRATION DES DONNÉES ==========

// Récupérer les filières et niveaux pour les formulaires
$filieres = $pdo->query("SELECT * FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les étudiants avec leurs informations complètes
$etudiants = $pdo->query("SELECT u.*, e.filiere_id, e.niveau_id, 
                         f.nom AS filiere_nom, n.code AS niveau_code
                         FROM users u
                         LEFT JOIN etudiants e ON u.id = e.user_id
                         LEFT JOIN filieres f ON e.filiere_id = f.id
                         LEFT JOIN niveaux n ON e.niveau_id = n.id
                         WHERE u.role = 'student'
                         ORDER BY u.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les annonces
$annonces = $pdo->query("SELECT a.*, u.nom AS auteur_nom, u.prenom AS auteur_prenom
                        FROM annonces a
                        LEFT JOIN users u ON a.auteur_id = u.id
                        ORDER BY a.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les notes (READ-ONLY - pas de modification pour la secrétaire)
$notes = $pdo->query("SELECT n.*, 
                     u.nom AS etudiant_nom, u.prenom AS etudiant_prenom,
                     m.nom AS matiere_nom,
                     s.nom AS semestre_nom,
                     f.nom AS filiere_nom, niv.code AS niveau_code
                     FROM notes n
                     JOIN users u ON n.etudiant_id = u.id
                     JOIN matieres m ON n.matiere_id = m.id
                     LEFT JOIN semestres s ON n.semestre_id = s.id
                     LEFT JOIN etudiants e ON u.id = e.user_id
                     LEFT JOIN filieres f ON e.filiere_id = f.id
                     LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                     ORDER BY n.created_at DESC
                     LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les emplois du temps
$emplois = $pdo->query("SELECT e.*, 
                       f.nom AS filiere_nom, n.code AS niveau_code,
                       m.nom AS matiere_nom,
                       u.nom AS prof_nom, u.prenom AS prof_prenom
                       FROM emplois e
                       LEFT JOIN filieres f ON e.filiere_id = f.id
                       LEFT JOIN niveaux n ON e.niveau_id = n.id
                       LEFT JOIN matieres m ON e.matiere_id = m.id
                       LEFT JOIN users u ON e.professeur_id = u.id
                       ORDER BY e.jour, e.heure_debut")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer toutes les personnes (tous les utilisateurs)
$personnes = $pdo->query("SELECT u.*, 
                         e.filiere_id, e.niveau_id,
                         f.nom AS filiere_nom, niv.code AS niveau_code
                         FROM users u
                         LEFT JOIN etudiants e ON u.id = e.user_id
                         LEFT JOIN filieres f ON e.filiere_id = f.id
                         LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                         ORDER BY u.role, u.nom, u.prenom")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_etudiants = count($etudiants);
$stats_annonces = count($annonces);
$stats_professeurs = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
$stats_filieres = count($filieres);
$stats_emplois = count($emplois);
$stats_notes = count($notes);

// Message de succès depuis redirection
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secrétariat - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="secretary_dashboard.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.webp" alt="I2SN Logo" class="sidebar-logo">
            <h2>I2SN Secrétariat</h2>
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="#etudiants" class="nav-item" onclick="showSection('etudiants')">
                <i class="fas fa-user-graduate"></i>
                <span>Étudiants</span>
            </a>
            <a href="#annonces" class="nav-item" onclick="showSection('annonces')">
                <i class="fas fa-bullhorn"></i>
                <span>Annonces</span>
            </a>
            <a href="#notes" class="nav-item" onclick="showSection('notes')">
                <i class="fas fa-file-alt"></i>
                <span>Notes</span>
                <span class="badge badge-readonly">Lecture</span>
            </a>
            <a href="#emplois" class="nav-item" onclick="showSection('emplois')">
                <i class="fas fa-calendar-alt"></i>
                <span>Emplois du Temps</span>
            </a>
            <a href="#personnes" class="nav-item" onclick="showSection('personnes')">
                <i class="fas fa-users"></i>
                <span>Personnes</span>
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
                <h1 id="page-title">Dashboard Secrétariat</h1>
            </div>
            <div class="header-right">
                <button class="theme-toggle" onclick="toggleTheme()" title="Changer le thème">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['nom'] . ' ' . $_SESSION['prenom']) ?></span>
                        <span class="user-role">Secrétaire</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success) ?></span>
                <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <div><?= htmlspecialchars($error) ?></div>
                    <?php endforeach; ?>
                </div>
                <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <!-- Dashboard Section -->
        <div id="dashboard-section" class="content-section active">
            <div class="stats-grid">
                <div class="stat-card stat-blue">
                    <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_etudiants ?></h3>
                        <p>Étudiants</p>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_professeurs ?></h3>
                        <p>Professeurs</p>
                    </div>
                </div>

                <div class="stat-card stat-purple">
                    <div class="stat-icon"><i class="fas fa-bullhorn"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_annonces ?></h3>
                        <p>Annonces</p>
                    </div>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_filieres ?></h3>
                        <p>Filières</p>
                    </div>
                </div>

                <div class="stat-card stat-pink">
                    <div class="stat-icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_emplois ?></h3>
                        <p>Emplois du Temps</p>
                    </div>
                </div>

                <div class="stat-card stat-teal">
                    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_notes ?></h3>
                        <p>Notes enregistrées</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <h2 class="section-title">Actions Rapides</h2>
            <div class="quick-actions">
                <div class="action-card card-blue" onclick="showSection('etudiants'); document.getElementById('addStudentBtn').click();">
                    <i class="fas fa-user-plus"></i>
                    <span>Inscrire un Étudiant</span>
                </div>
                <div class="action-card card-purple" onclick="showSection('annonces'); document.getElementById('addAnnonceBtn').click();">
                    <i class="fas fa-bullhorn"></i>
                    <span>Nouvelle Annonce</span>
                </div>
                <div class="action-card card-green" onclick="showSection('notes')">
                    <i class="fas fa-file-alt"></i>
                    <span>Consulter les Notes</span>
                </div>
                <div class="action-card card-orange" onclick="showSection('emplois')">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Voir les Emplois</span>
                </div>
                <div class="action-card card-teal" onclick="showSection('personnes')">
                    <i class="fas fa-users"></i>
                    <span>Liste des Personnes</span>
                </div>
                <div class="action-card card-red" onclick="window.location.href='change_password.php'">
                    <i class="fas fa-key"></i>
                    <span>Changer Mot de Passe</span>
                </div>
            </div>

            <!-- Recent Inscriptions -->
            <h2 class="section-title">Inscriptions Récentes</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Filière</th>
                            <th>Niveau</th>
                            <th>Date d'inscription</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $recent_students = array_slice($etudiants, 0, 5);
                        if (empty($recent_students)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-user-graduate"></i>
                                    <p>Aucune inscription récente</p>
                                </td>
                            </tr>
                        <?php else: 
                            foreach ($recent_students as $student): ?>
                                <tr>
                                    <td><?= htmlspecialchars($student['nom']) ?></td>
                                    <td><?= htmlspecialchars($student['prenom']) ?></td>
                                    <td><?= htmlspecialchars($student['email']) ?></td>
                                    <td><?= htmlspecialchars($student['filiere_nom'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($student['niveau_code'] ?? 'N/A') ?></td>
                                    <td><?= date('d/m/Y', strtotime($student['created_at'])) ?></td>
                                </tr>
                            <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
                    </div>
                </div>

                <div class="stat-card stat-indigo">
                    <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_messages ?></h3>
                        <p>Messages Reçus</p>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Actions Rapides</h2>
                <div class="action-buttons">
                    <button onclick="showSection('teachers')" class="action-btn btn-green">
                        <i class="fas fa-plus"></i> Ajouter un Professeur
                    </button>
                    <button onclick="showSection('secretaries')" class="action-btn btn-purple">
                        <i class="fas fa-plus"></i> Ajouter un Secrétaire
                    </button>
                    <button onclick="showSection('filieres')" class="action-btn btn-orange">
                        <i class="fas fa-plus"></i> Ajouter une Filière
                    </button>
                    <button onclick="showSection('matieres')" class="action-btn btn-blue">
                        <i class="fas fa-plus"></i> Ajouter une Matière
                    </button>
                </div>
            </div>
        </div>

        <!-- Étudiants Section -->
        <div id="etudiants-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-user-graduate"></i> Gestion des Étudiants</h2>
                <button id="addStudentBtn" class="btn btn-primary" onclick="openModal('addStudentModal')">
                    <i class="fas fa-plus"></i> Inscrire un Étudiant
                </button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom Complet</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Filière</th>
                            <th>Niveau</th>
                            <th>Date Inscription</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($etudiants)): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <i class="fas fa-user-graduate"></i>
                                    <p>Aucun étudiant inscrit</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($etudiants as $etudiant): ?>
                                <tr>
                                    <td><?= $etudiant['id'] ?></td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($etudiant['prenom'], 0, 1) . substr($etudiant['nom'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                    <td><code><?= htmlspecialchars($etudiant['username']) ?></code></td>
                                    <td><?= htmlspecialchars($etudiant['filiere_nom'] ?? 'N/A') ?></td>
                                    <td><span class="badge badge-info"><?= htmlspecialchars($etudiant['niveau_code'] ?? 'N/A') ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($etudiant['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons-inline">
                                            <button class="btn-icon btn-delete" title="Supprimer" 
                                                    onclick="deleteStudent(<?= $etudiant['id'] ?>, '<?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?>')">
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

        <!-- Annonces Section -->
        <div id="annonces-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-bullhorn"></i> Gestion des Annonces</h2>
                <button id="addAnnonceBtn" class="btn btn-primary" onclick="openModal('addAnnonceModal')">
                    <i class="fas fa-plus"></i> Nouvelle Annonce
                </button>
            </div>

            <div class="annonces-grid">
                <?php if (empty($annonces)): ?>
                    <div class="empty-state-card">
                        <i class="fas fa-bullhorn"></i>
                        <h3>Aucune annonce</h3>
                        <p>Créez votre première annonce pour informer les étudiants</p>
                        <button class="btn btn-primary" onclick="openModal('addAnnonceModal')">
                            <i class="fas fa-plus"></i> Créer une annonce
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($annonces as $annonce): ?>
                        <div class="annonce-card annonce-<?= htmlspecialchars($annonce['type']) ?>">
                            <div class="annonce-header">
                                <h3><?= htmlspecialchars($annonce['titre']) ?></h3>
                                <span class="annonce-type-badge"><?= htmlspecialchars($annonce['type']) ?></span>
                            </div>
                            <p class="annonce-content"><?= nl2br(htmlspecialchars($annonce['contenu'])) ?></p>
                            <div class="annonce-footer">
                                <small>
                                    <i class="fas fa-user"></i> <?= htmlspecialchars($annonce['auteur_prenom'] . ' ' . $annonce['auteur_nom']) ?>
                                    <i class="fas fa-calendar"></i> <?= date('d/m/Y', strtotime($annonce['created_at'])) ?>
                                </small>
                                <div class="action-buttons-inline">
                                    <button class="btn-icon btn-edit" title="Modifier" 
                                        onclick='editAnnonce(<?= $annonce['id'] ?>, <?= json_encode([
                                            "titre" => $annonce['titre'],
                                            "contenu" => $annonce['contenu'],
                                            "type" => $annonce['type']
                                        ]) ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-icon btn-delete" title="Supprimer" 
                                            onclick="deleteAnnonce(<?= $annonce['id'] ?>, '<?= htmlspecialchars($annonce['titre']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notes Section (READ-ONLY) -->
        <div id="notes-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Consultation des Notes</h2>
                <span class="badge badge-readonly-large">
                    <i class="fas fa-eye"></i> Lecture seule - Modification réservée aux professeurs
                </span>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Étudiant</th>
                            <th>Filière / Niveau</th>
                            <th>Matière</th>
                            <th>Semestre</th>
                            <th>Note CC</th>
                            <th>Note Examen</th>
                            <th>Moyenne</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($notes)): ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <i class="fas fa-file-alt"></i>
                                    <p>Aucune note enregistrée</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($notes as $note): ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($note['etudiant_prenom'], 0, 1) . substr($note['etudiant_nom'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($note['etudiant_prenom'] . ' ' . $note['etudiant_nom']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <small><?= htmlspecialchars($note['filiere_nom'] ?? 'N/A') ?></small><br>
                                        <span class="badge badge-info"><?= htmlspecialchars($note['niveau_code'] ?? 'N/A') ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($note['matiere_nom']) ?></td>
                                    <td><?= htmlspecialchars($note['semestre_nom'] ?? 'N/A') ?></td>
                                    <td><span class="note-badge"><?= number_format($note['note_cc'], 2) ?>/20</span></td>
                                    <td><span class="note-badge"><?= number_format($note['note_examen'], 2) ?>/20</span></td>
                                    <td><span class="note-badge note-moyenne"><?= number_format($note['moyenne'], 2) ?>/20</span></td>
                                    <td><?= date('d/m/Y', strtotime($note['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Emplois du Temps Section -->
        <div id="emplois-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-calendar-alt"></i> Emplois du Temps</h2>
            </div>

            <div class="emplois-grid">
                <?php if (empty($emplois)): ?>
                    <div class="empty-state-card">
                        <i class="fas fa-calendar-alt"></i>
                        <h3>Aucun emploi du temps</h3>
                        <p>Les emplois du temps apparaîtront ici une fois configurés</p>
                    </div>
                <?php else: 
                    // Grouper par jour
                    $emplois_par_jour = [];
                    foreach ($emplois as $emploi) {
                        $emplois_par_jour[$emploi['jour']][] = $emploi;
                    }
                    $jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
                    
                    foreach ($jours as $jour):
                        if (isset($emplois_par_jour[$jour])):
                ?>
                    <div class="emploi-day-card">
                        <h3 class="emploi-day-title"><?= $jour ?></h3>
                        <div class="emploi-items">
                            <?php foreach ($emplois_par_jour[$jour] as $emploi): ?>
                                <div class="emploi-item">
                                    <div class="emploi-time">
                                        <i class="fas fa-clock"></i>
                                        <?= htmlspecialchars($emploi['heure_debut']) ?> - <?= htmlspecialchars($emploi['heure_fin']) ?>
                                    </div>
                                    <div class="emploi-details">
                                        <strong><?= htmlspecialchars($emploi['matiere_nom']) ?></strong>
                                        <small>
                                            <?= htmlspecialchars($emploi['filiere_nom']) ?> - <?= htmlspecialchars($emploi['niveau_code']) ?>
                                        </small>
                                        <small class="emploi-prof">
                                            <i class="fas fa-chalkboard-teacher"></i>
                                            <?= htmlspecialchars($emploi['prof_prenom'] . ' ' . $emploi['prof_nom']) ?>
                                        </small>
                                        <?php if ($emploi['salle']): ?>
                                            <small class="emploi-salle">
                                                <i class="fas fa-door-open"></i> <?= htmlspecialchars($emploi['salle']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php 
                        endif;
                    endforeach;
                endif; ?>
            </div>
        </div>

        <!-- Personnes Section -->
        <div id="personnes-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-users"></i> Liste des Personnes</h2>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom Complet</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Filière / Niveau</th>
                            <th>Date d'inscription</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($personnes)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <p>Aucune personne enregistrée</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($personnes as $personne): ?>
                                <tr>
                                    <td><?= $personne['id'] ?></td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($personne['prenom'], 0, 1) . substr($personne['nom'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($personne['prenom'] . ' ' . $personne['nom']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($personne['email']) ?></td>
                                    <td>
                                        <?php
                                        $role_icons = [
                                            'student' => '<i class="fas fa-user-graduate"></i> Étudiant',
                                            'teacher' => '<i class="fas fa-chalkboard-teacher"></i> Professeur',
                                            'secretary' => '<i class="fas fa-user-tie"></i> Secrétaire',
                                            'admin' => '<i class="fas fa-user-shield"></i> Administrateur'
                                        ];
                                        $role_class = [
                                            'student' => 'badge-info',
                                            'teacher' => 'badge-success',
                                            'secretary' => 'badge-purple',
                                            'admin' => 'badge-danger'
                                        ];
                                        ?>
                                        <span class="badge <?= $role_class[$personne['role']] ?? 'badge-secondary' ?>">
                                            <?= $role_icons[$personne['role']] ?? $personne['role'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($personne['role'] === 'student' && $personne['filiere_nom']): ?>
                                            <?= htmlspecialchars($personne['filiere_nom']) ?> - 
                                            <span class="badge badge-info"><?= htmlspecialchars($personne['niveau_code']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($personne['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


    <!-- Modals -->
    
    <!-- Add Student Modal -->
    <div id="addStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-graduate"></i> Inscrire un Étudiant</h2>
                <button class="modal-close" onclick="closeModal('addStudentModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nom *</label>
                        <input type="text" name="student_nom" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Prénom *</label>
                        <input type="text" name="student_prenom" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="student_email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Username *</label>
                        <input type="text" name="student_username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Mot de passe *</label>
                    <input type="password" name="student_password" required minlength="6">
                    <small>Minimum 6 caractères</small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Filière</label>
                        <select name="student_filiere">
                            <option value="">Choisir une filière (optionnel)</option>
                            <?php foreach ($filieres as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-layer-group"></i> Niveau</label>
                        <select name="student_niveau">
                            <option value="">Choisir un niveau (optionnel)</option>
                            <?php foreach ($niveaux as $n): ?>
                                <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addStudentModal')">Annuler</button>
                    <button type="submit" name="add_student" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Inscrire
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Annonce Modal -->
    <div id="addAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bullhorn"></i> Nouvelle Annonce</h2>
                <button class="modal-close" onclick="closeModal('addAnnonceModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Titre *</label>
                    <input type="text" name="annonce_titre" required placeholder="Ex: Rentrée universitaire 2024">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Contenu *</label>
                    <textarea name="annonce_contenu" required rows="5" placeholder="Détails de l'annonce..."></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Type d'annonce *</label>
                    <select name="annonce_type" required>
                        <option value="info">Information</option>
                        <option value="urgent">Urgent</option>
                        <option value="event">Événement</option>
                        <option value="exam">Examen</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addAnnonceModal')">Annuler</button>
                    <button type="submit" name="add_annonce" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Publier
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Annonce Modal -->
    <div id="editAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier l'Annonce</h2>
                <button class="modal-close" onclick="closeModal('editAnnonceModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <input type="hidden" name="annonce_id" id="edit_annonce_id">
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Titre *</label>
                    <input type="text" name="edit_annonce_titre" id="edit_annonce_titre" required>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Contenu *</label>
                    <textarea name="edit_annonce_contenu" id="edit_annonce_contenu" required rows="5"></textarea>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Type d'annonce *</label>
                    <select name="edit_annonce_type" id="edit_annonce_type" required>
                        <option value="info">Information</option>
                        <option value="urgent">Urgent</option>
                        <option value="event">Événement</option>
                        <option value="exam">Examen</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editAnnonceModal')">Annuler</button>
                    <button type="submit" name="edit_annonce" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Section Navigation
        function showSection(sectionName) {
            // Hide all sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show selected section
            const targetSection = document.getElementById(sectionName + '-section');
            if (targetSection) {
                targetSection.classList.add('active');
            }
            
            // Update nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            event.target.closest('.nav-item').classList.add('active');
            
            // Update page title
            const titles = {
                'dashboard': 'Dashboard Secrétariat',
                'etudiants': 'Gestion des Étudiants',
                'annonces': 'Gestion des Annonces',
                'notes': 'Consultation des Notes',
                'emplois': 'Emplois du Temps',
                'personnes': 'Liste des Personnes'
            };
            document.getElementById('page-title').textContent = titles[sectionName] || 'Dashboard';
        }

        // Modal Management
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
            document.body.style.overflow = '';
        }

        // Close modal on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal(this.id);
                }
            });
        });

        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('secretary_theme', newTheme);
            
            // Update icon
            const icon = document.querySelector('.theme-toggle i');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Load theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('secretary_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            const icon = document.querySelector('.theme-toggle i');
            if (icon) {
                icon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
            }
        });

        // Sidebar Toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('collapsed');
        }

        // Edit Annonce
        function editAnnonce(id, data) {
            document.getElementById('edit_annonce_id').value = id;
            document.getElementById('edit_annonce_titre').value = data.titre;
            document.getElementById('edit_annonce_contenu').value = data.contenu;
            document.getElementById('edit_annonce_type').value = data.type;
            openModal('editAnnonceModal');
        }

        // Delete Annonce
        function deleteAnnonce(id, nom) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'annonce "${nom}" ?`)) {
                window.location.href = `secretary_dashboard_new.php?delete_annonce=${id}`;
            }
        }

        // Delete Student
        function deleteStudent(id, nom) {
            if (confirm(`Êtes-vous sûr de vouloir supprimer l'étudiant "${nom}" ?`)) {
                window.location.href = `secretary_dashboard_new.php?delete_student=${id}`;
            }
        }

        // Auto-hide alerts
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
