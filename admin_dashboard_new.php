<?php
session_start();
require 'config.php';

// Sécurité : accès réservé à l'admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: Etudiants.php');
    exit;
}

$errors = [];
$success = '';

// ========== GESTION DES PROFESSEURS ==========
if (isset($_POST['add_teacher'])) {
    $nom = trim($_POST['teacher_nom']);
    $prenom = trim($_POST['teacher_prenom']);
    $email = trim($_POST['teacher_email']);
    $username = trim($_POST['teacher_username']);
    $password = trim($_POST['teacher_password']);
    
    if (empty($nom) || empty($prenom) || empty($email) || empty($username) || empty($password)) {
        $errors[] = "Tous les champs sont obligatoires pour ajouter un professeur.";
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
                                  VALUES (:nom, :prenom, :email, :username, :password, 'teacher')");
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'username' => $username,
                'password' => $hashed_password
            ]);
            $success = "Professeur ajouté avec succès !";
        }
    }
}

// ========== GESTION DES SECRÉTAIRES ==========
if (isset($_POST['add_secretary'])) {
    $nom = trim($_POST['secretary_nom']);
    $prenom = trim($_POST['secretary_prenom']);
    $email = trim($_POST['secretary_email']);
    $username = trim($_POST['secretary_username']);
    $password = trim($_POST['secretary_password']);
    
    if (empty($nom) || empty($prenom) || empty($email) || empty($username) || empty($password)) {
        $errors[] = "Tous les champs sont obligatoires pour ajouter un secrétaire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
        $check->execute(['username' => $username, 'email' => $email]);
        
        if ($check->rowCount() > 0) {
            $errors[] = "Ce nom d'utilisateur ou email existe déjà.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, username, password, role) 
                                  VALUES (:nom, :prenom, :email, :username, :password, 'secretary')");
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'username' => $username,
                'password' => $hashed_password
            ]);
            $success = "Secrétaire ajouté avec succès !";
        }
    }
}

// ========== GESTION DES FILIÈRES ==========
if (isset($_POST['add_filiere'])) {
    $nom = trim($_POST['filiere_nom']);
    if ($nom === '') {
        $errors[] = "Le nom de la filière ne peut pas être vide.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO filieres (nom) VALUES (:nom)");
        $stmt->execute(['nom' => $nom]);
        $success = "Filière ajoutée avec succès.";
    }
}

// ========== GESTION DES NIVEAUX ==========
if (isset($_POST['add_niveau'])) {
    $code = trim($_POST['niveau_code']);
    if ($code === '') {
        $errors[] = "Le code du niveau ne peut pas être vide.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO niveaux (code) VALUES (:code)");
        $stmt->execute(['code' => $code]);
        $success = "Niveau ajouté avec succès.";
    }
}

// ========== GESTION DES MATIÈRES ==========
if (isset($_POST['add_matiere'])) {
    $nom = trim($_POST['matiere_nom']);
    $filiere_id = intval($_POST['matiere_filiere']);
    $niveau_id = intval($_POST['matiere_niveau']);

    if ($nom === '' || $filiere_id === 0 || $niveau_id === 0) {
        $errors[] = "Tous les champs pour la matière sont obligatoires.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO matieres (nom, filiere_id, niveau_id) 
                              VALUES (:nom, :filiere_id, :niveau_id)");
        $stmt->execute(['nom' => $nom, 'filiere_id' => $filiere_id, 'niveau_id' => $niveau_id]);
        $success = "Matière ajoutée avec succès.";
    }
}

// ========== SUPPRESSIONS ==========
if (isset($_GET['delete'])) {
    $type = $_GET['type'] ?? '';
    $id = intval($_GET['id']);

    switch ($type) {
        case 'filiere':
            $pdo->prepare("DELETE FROM filieres WHERE id = :id")->execute(['id' => $id]);
            $success = "Filière supprimée.";
            break;
        case 'niveau':
            $pdo->prepare("DELETE FROM niveaux WHERE id = :id")->execute(['id' => $id]);
            $success = "Niveau supprimé.";
            break;
        case 'matiere':
            $pdo->prepare("DELETE FROM matieres WHERE id = :id")->execute(['id' => $id]);
            $success = "Matière supprimée.";
            break;
        case 'teacher':
            $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'teacher'")->execute(['id' => $id]);
            $success = "Professeur supprimé.";
            break;
        case 'secretary':
            $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'secretary'")->execute(['id' => $id]);
            $success = "Secrétaire supprimé.";
            break;
    }
    header('Location: admin_dashboard.php?success=' . urlencode($success));
    exit;
}

// Récupérer les données pour les afficher
$filieres = $pdo->query("SELECT * FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query("SELECT m.*, f.nom AS filiere_nom, n.code AS niveau_code 
                        FROM matieres m
                        JOIN filieres f ON m.filiere_id = f.id
                        JOIN niveaux n ON m.niveau_id = n.id
                        ORDER BY m.nom")->fetchAll(PDO::FETCH_ASSOC);
$professeurs = $pdo->query("SELECT * FROM users WHERE role = 'teacher' ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);
$secretaires = $pdo->query("SELECT * FROM users WHERE role = 'secretary' ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_etudiants = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$stats_professeurs = count($professeurs);
$stats_secretaires = count($secretaires);
$stats_filieres = count($filieres);
$stats_matieres = count($matieres);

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
    <title>Admin Dashboard - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin_dashboard.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.webp" alt="I2SN Logo" class="sidebar-logo">
            <h2>I2SN Admin</h2>
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="#teachers" class="nav-item" onclick="showSection('teachers')">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Professeurs</span>
            </a>
            <a href="#secretaries" class="nav-item" onclick="showSection('secretaries')">
                <i class="fas fa-user-tie"></i>
                <span>Secrétaires</span>
            </a>
            <a href="#filieres" class="nav-item" onclick="showSection('filieres')">
                <i class="fas fa-graduation-cap"></i>
                <span>Filières</span>
            </a>
            <a href="#niveaux" class="nav-item" onclick="showSection('niveaux')">
                <i class="fas fa-layer-group"></i>
                <span>Niveaux</span>
            </a>
            <a href="#matieres" class="nav-item" onclick="showSection('matieres')">
                <i class="fas fa-book"></i>
                <span>Matières</span>
            </a>
            <a href="view_messages.php" class="nav-item" target="_blank">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <span class="badge">Nouveau</span>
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
                <h1 id="page-title">Dashboard Administrateur</h1>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($_SESSION['nom'] ?? 'Admin') ?></span>
                        <span class="user-role">Administrateur</span>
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
                    <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_secretaires ?></h3>
                        <p>Secrétaires</p>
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
                    <div class="stat-icon"><i class="fas fa-book"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_matieres ?></h3>
                        <p>Matières</p>
                    </div>
                </div>

                <div class="stat-card stat-teal">
                    <div class="stat-icon"><i class="fas fa-layer-group"></i></div>
                    <div class="stat-details">
                        <h3><?= count($niveaux) ?></h3>
                        <p>Niveaux</p>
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

        <!-- Teachers Section -->
        <div id="teachers-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-chalkboard-teacher"></i> Gestion des Professeurs</h2>
                <button class="btn btn-primary" onclick="openModal('addTeacherModal')">
                    <i class="fas fa-plus"></i> Nouveau Professeur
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
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($professeurs)): ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>Aucun professeur enregistré</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($professeurs as $prof): ?>
                                <tr>
                                    <td><?= $prof['id'] ?></td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($prof['prenom'], 0, 1) . substr($prof['nom'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($prof['prenom'] . ' ' . $prof['nom']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($prof['email']) ?></td>
                                    <td><code><?= htmlspecialchars($prof['username']) ?></code></td>
                                    <td>
                                        <div class="action-buttons-inline">
                                            <button class="btn-icon btn-edit" title="Modifier" onclick="editUser(<?= $prof['id'] ?>, 'teacher')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-icon btn-delete" title="Supprimer" 
                                                    onclick="deleteItem('teacher', <?= $prof['id'] ?>, '<?= htmlspecialchars($prof['prenom'] . ' ' . $prof['nom']) ?>')">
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

        <!-- Secretaries Section -->
        <div id="secretaries-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-user-tie"></i> Gestion des Secrétaires</h2>
                <button class="btn btn-primary" onclick="openModal('addSecretaryModal')">
                    <i class="fas fa-plus"></i> Nouveau Secrétaire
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
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($secretaires)): ?>
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <p>Aucun secrétaire enregistré</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($secretaires as $sec): ?>
                                <tr>
                                    <td><?= $sec['id'] ?></td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?= strtoupper(substr($sec['prenom'], 0, 1) . substr($sec['nom'], 0, 1)) ?>
                                            </div>
                                            <span><?= htmlspecialchars($sec['prenom'] . ' ' . $sec['nom']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($sec['email']) ?></td>
                                    <td><code><?= htmlspecialchars($sec['username']) ?></code></td>
                                    <td>
                                        <div class="action-buttons-inline">
                                            <button class="btn-icon btn-edit" title="Modifier" onclick="editUser(<?= $sec['id'] ?>, 'secretary')">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-icon btn-delete" title="Supprimer" 
                                                    onclick="deleteItem('secretary', <?= $sec['id'] ?>, '<?= htmlspecialchars($sec['prenom'] . ' ' . $sec['nom']) ?>')">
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

        <!-- Filieres Section -->
        <div id="filieres-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-graduation-cap"></i> Gestion des Filières</h2>
                <button class="btn btn-primary" onclick="openModal('addFiliereModal')">
                    <i class="fas fa-plus"></i> Nouvelle Filière
                </button>
            </div>

            <div class="cards-grid">
                <?php foreach ($filieres as $filiere): ?>
                    <div class="card">
                        <div class="card-icon"><i class="fas fa-graduation-cap"></i></div>
                        <div class="card-content">
                            <h3><?= htmlspecialchars($filiere['nom']) ?></h3>
                            <p>ID: <?= $filiere['id'] ?></p>
                        </div>
                        <div class="card-actions">
                            <button class="btn-icon btn-delete" onclick="deleteItem('filiere', <?= $filiere['id'] ?>, '<?= htmlspecialchars($filiere['nom']) ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Niveaux Section -->
        <div id="niveaux-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-layer-group"></i> Gestion des Niveaux</h2>
                <button class="btn btn-primary" onclick="openModal('addNiveauModal')">
                    <i class="fas fa-plus"></i> Nouveau Niveau
                </button>
            </div>

            <div class="cards-grid">
                <?php foreach ($niveaux as $niveau): ?>
                    <div class="card">
                        <div class="card-icon"><i class="fas fa-layer-group"></i></div>
                        <div class="card-content">
                            <h3><?= htmlspecialchars($niveau['code']) ?></h3>
                            <p>ID: <?= $niveau['id'] ?></p>
                        </div>
                        <div class="card-actions">
                            <button class="btn-icon btn-delete" onclick="deleteItem('niveau', <?= $niveau['id'] ?>, '<?= htmlspecialchars($niveau['code']) ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Matieres Section -->
        <div id="matieres-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-book"></i> Gestion des Matières</h2>
                <button class="btn btn-primary" onclick="openModal('addMatiereModal')">
                    <i class="fas fa-plus"></i> Nouvelle Matière
                </button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Filière</th>
                            <th>Niveau</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matieres as $matiere): ?>
                            <tr>
                                <td><?= $matiere['id'] ?></td>
                                <td><strong><?= htmlspecialchars($matiere['nom']) ?></strong></td>
                                <td><span class="badge badge-primary"><?= htmlspecialchars($matiere['filiere_nom']) ?></span></td>
                                <td><span class="badge badge-success"><?= htmlspecialchars($matiere['niveau_code']) ?></span></td>
                                <td>
                                    <button class="btn-icon btn-delete" onclick="deleteItem('matiere', <?= $matiere['id'] ?>, '<?= htmlspecialchars($matiere['nom']) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Add Teacher Modal -->
    <div id="addTeacherModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-chalkboard-teacher"></i> Nouveau Professeur</h2>
                <button class="modal-close" onclick="closeModal('addTeacherModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nom *</label>
                        <input type="text" name="teacher_nom" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Prénom *</label>
                        <input type="text" name="teacher_prenom" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="teacher_email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Username *</label>
                        <input type="text" name="teacher_username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Mot de passe *</label>
                    <input type="password" name="teacher_password" required minlength="6">
                    <small>Minimum 6 caractères</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addTeacherModal')">Annuler</button>
                    <button type="submit" name="add_teacher" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Secretary Modal -->
    <div id="addSecretaryModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-tie"></i> Nouveau Secrétaire</h2>
                <button class="modal-close" onclick="closeModal('addSecretaryModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nom *</label>
                        <input type="text" name="secretary_nom" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Prénom *</label>
                        <input type="text" name="secretary_prenom" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="secretary_email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Username *</label>
                        <input type="text" name="secretary_username" required>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Mot de passe *</label>
                    <input type="password" name="secretary_password" required minlength="6">
                    <small>Minimum 6 caractères</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addSecretaryModal')">Annuler</button>
                    <button type="submit" name="add_secretary" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Filiere Modal -->
    <div id="addFiliereModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-graduation-cap"></i> Nouvelle Filière</h2>
                <button class="modal-close" onclick="closeModal('addFiliereModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nom de la filière *</label>
                    <input type="text" name="filiere_nom" required placeholder="Ex: Informatique">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addFiliereModal')">Annuler</button>
                    <button type="submit" name="add_filiere" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Niveau Modal -->
    <div id="addNiveauModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-layer-group"></i> Nouveau Niveau</h2>
                <button class="modal-close" onclick="closeModal('addNiveauModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Code du niveau *</label>
                    <input type="text" name="niveau_code" required placeholder="Ex: L1, L2, M1">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addNiveauModal')">Annuler</button>
                    <button type="submit" name="add_niveau" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Matiere Modal -->
    <div id="addMatiereModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-book"></i> Nouvelle Matière</h2>
                <button class="modal-close" onclick="closeModal('addMatiereModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Nom de la matière *</label>
                    <input type="text" name="matiere_nom" required placeholder="Ex: Programmation Web">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-graduation-cap"></i> Filière *</label>
                        <select name="matiere_filiere" required>
                            <option value="">Choisir une filière</option>
                            <?php foreach ($filieres as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-layer-group"></i> Niveau *</label>
                        <select name="matiere_niveau" required>
                            <option value="">Choisir un niveau</option>
                            <?php foreach ($niveaux as $n): ?>
                                <option value="<?= $n['id'] ?>"><?= htmlspecialchars($n['code']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addMatiereModal')">Annuler</button>
                    <button type="submit" name="add_matiere" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="admin_dashboard.js"></script>
</body>
</html>
