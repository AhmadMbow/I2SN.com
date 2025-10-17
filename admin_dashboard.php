<?php
session_start();
require 'config.php';

// Sécurité : accès réservé à l'admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: Etudiants.php');
    exit;
}

$errors = [];
// Ne pas initialiser $success et $error ici, les récupérer depuis GET d'abord
if (isset($_GET['success']) && !empty($_GET['success'])) {
    $success = $_GET['success'];
}
if (isset($_GET['error']) && !empty($_GET['error'])) {
    $error = $_GET['error'];
}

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
            
            $teacher_id = $pdo->lastInsertId();
            
            // Affecter les matières si sélectionnées
            if (isset($_POST['teacher_matieres']) && is_array($_POST['teacher_matieres'])) {
                foreach ($_POST['teacher_matieres'] as $matiere_id) {
                    $stmt_mat = $pdo->prepare("INSERT INTO prof_matieres (professeur_id, matiere_id) VALUES (:professeur_id, :matiere_id)");
                    $stmt_mat->execute(['professeur_id' => $teacher_id, 'matiere_id' => $matiere_id]);
                }
            }
            
            $success = "Professeur ajouté avec succès !";
        }
    }
}

// ========== MODIFICATION DES PROFESSEURS ==========
if (isset($_POST['edit_teacher'])) {
    $teacher_id = intval($_POST['teacher_id']);
    $nom = trim($_POST['edit_teacher_nom']);
    $prenom = trim($_POST['edit_teacher_prenom']);
    $email = trim($_POST['edit_teacher_email']);
    $username = trim($_POST['edit_teacher_username']);
    
    if (empty($nom) || empty($prenom) || empty($email) || empty($username)) {
        $errors[] = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email n'est pas valide.";
    } else {
        // Vérifier si le username ou email existe déjà (sauf pour ce professeur)
        $check = $pdo->prepare("SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id");
        $check->execute(['username' => $username, 'email' => $email, 'id' => $teacher_id]);
        
        if ($check->rowCount() > 0) {
            $errors[] = "Ce nom d'utilisateur ou email est déjà utilisé par un autre utilisateur.";
        } else {
            // Mettre à jour les informations du professeur
            $stmt = $pdo->prepare("UPDATE users SET nom = :nom, prenom = :prenom, email = :email, username = :username WHERE id = :id");
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'username' => $username,
                'id' => $teacher_id
            ]);
            
            // Mettre à jour le mot de passe si fourni
            if (!empty($_POST['edit_teacher_password'])) {
                $hashed_password = password_hash(trim($_POST['edit_teacher_password']), PASSWORD_DEFAULT);
                $stmt_pwd = $pdo->prepare("UPDATE users SET password = :password WHERE id = :id");
                $stmt_pwd->execute(['password' => $hashed_password, 'id' => $teacher_id]);
            }
            
            // Supprimer les anciennes affectations de matières
            $pdo->prepare("DELETE FROM prof_matieres WHERE professeur_id = :professeur_id")->execute(['professeur_id' => $teacher_id]);
            
            // Ajouter les nouvelles affectations
            if (isset($_POST['edit_teacher_matieres']) && is_array($_POST['edit_teacher_matieres'])) {
                foreach ($_POST['edit_teacher_matieres'] as $matiere_id) {
                    $stmt_mat = $pdo->prepare("INSERT INTO prof_matieres (professeur_id, matiere_id) VALUES (:professeur_id, :matiere_id)");
                    $stmt_mat->execute(['professeur_id' => $teacher_id, 'matiere_id' => intval($matiere_id)]);
                }
            }
            
            $success = "Professeur modifié avec succès !";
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
            // Vérifier si la filière est utilisée
            $check = $pdo->prepare("SELECT COUNT(*) FROM etudiants WHERE filiere_id = :id");
            $check->execute(['id' => $id]);
            $etudiantsCount = $check->fetchColumn();
            
            $check2 = $pdo->prepare("SELECT COUNT(*) FROM emplois_creneaux WHERE filiere_id = :id");
            $check2->execute(['id' => $id]);
            $emploisCount = $check2->fetchColumn();
            
            if ($etudiantsCount > 0 || $emploisCount > 0) {
                $usages = [];
                if ($etudiantsCount > 0) $usages[] = "$etudiantsCount étudiant(s)";
                if ($emploisCount > 0) $usages[] = "$emploisCount emploi(s) du temps";
                $error = "Impossible de supprimer cette filière : elle est utilisée par " . implode(" et ", $usages) . ".";
            } else {
                $pdo->prepare("DELETE FROM filieres WHERE id = :id")->execute(['id' => $id]);
                $success = "Filière supprimée.";
            }
            break;
        case 'niveau':
            // Vérifier si le niveau est utilisé
            $check = $pdo->prepare("SELECT COUNT(*) FROM etudiants WHERE niveau_id = :id");
            $check->execute(['id' => $id]);
            if ($check->fetchColumn() > 0) {
                $error = "Impossible de supprimer ce niveau : il est utilisé par des étudiants.";
            } else {
                $pdo->prepare("DELETE FROM niveaux WHERE id = :id")->execute(['id' => $id]);
                $success = "Niveau supprimé.";
            }
            break;
        case 'matiere':
            // Vérifier si la matière est utilisée dans les notes, emplois du temps ou assignations professeurs
            $check = $pdo->prepare("SELECT COUNT(*) FROM notes WHERE matiere_id = :id");
            $check->execute(['id' => $id]);
            $notesCount = $check->fetchColumn();
            
            $check2 = $pdo->prepare("SELECT COUNT(*) FROM emplois_creneaux WHERE matiere_id = :id");
            $check2->execute(['id' => $id]);
            $emploisCount = $check2->fetchColumn();
            
            $check3 = $pdo->prepare("SELECT COUNT(*) FROM prof_matieres WHERE matiere_id = :id");
            $check3->execute(['id' => $id]);
            $profCount = $check3->fetchColumn();
            
            if ($notesCount > 0 || $emploisCount > 0 || $profCount > 0) {
                $usages = [];
                if ($notesCount > 0) $usages[] = "$notesCount note(s)";
                if ($emploisCount > 0) $usages[] = "$emploisCount emploi(s) du temps";
                if ($profCount > 0) $usages[] = "$profCount assignation(s) professeur(s)";
                $error = "Impossible de supprimer cette matière : elle est utilisée dans " . implode(" et ", $usages) . ".";
            } else {
                $pdo->prepare("DELETE FROM matieres WHERE id = :id")->execute(['id' => $id]);
                $success = "Matière supprimée.";
            }
            break;
        case 'teacher':
            // Vérifier si le professeur a des cours assignés
            $check = $pdo->prepare("SELECT COUNT(*) FROM emplois_creneaux WHERE professeur_id = :id");
            $check->execute(['id' => $id]);
            if ($check->fetchColumn() > 0) {
                $error = "Impossible de supprimer ce professeur : il a des cours assignés dans l'emploi du temps.";
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'teacher'")->execute(['id' => $id]);
                $success = "Professeur supprimé.";
            }
            break;
        case 'secretary':
            $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'secretary'")->execute(['id' => $id]);
            $success = "Secrétaire supprimé.";
            break;
    }
    
    // Rediriger avec le message approprié
    if (isset($error) && !empty($error)) {
        // Priorité à l'erreur si elle existe
        header('Location: admin_dashboard.php?error=' . urlencode($error));
    } elseif (isset($success) && !empty($success)) {
        header('Location: admin_dashboard.php?success=' . urlencode($success));
    } else {
        header('Location: admin_dashboard.php?error=' . urlencode("Erreur inconnue lors de la suppression"));
    }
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

// Récupérer les messages de contact
$messages_dir = __DIR__ . '/messages_backup/';
$messages = [];
if (is_dir($messages_dir)) {
    $files = glob($messages_dir . '*.html');
    rsort($files); // Plus récents en premier
    
    foreach ($files as $file) {
        $content = file_get_contents($file);
        $file_time = filemtime($file);
        $filename = basename($file);
        
        // Extraire les informations du message
        preg_match('/<strong>Nom:<\/strong>\s*(.+?)<br>/s', $content, $nom_match);
        preg_match('/<strong>Email:<\/strong>\s*<a[^>]*>([^<]+)<\/a>/s', $content, $email_match);
        preg_match('/<strong>Téléphone:<\/strong>\s*(.+?)<br>/s', $content, $tel_match);
        preg_match('/<strong>Sujet:<\/strong>\s*(.+?)<br>/s', $content, $sujet_match);
        preg_match('/<strong>Message:<\/strong><\/p>\s*<p[^>]*>(.+?)<\/p>/s', $content, $message_match);
        
        $messages[] = [
            'filename' => $filename,
            'nom' => trim(strip_tags($nom_match[1] ?? 'Inconnu')),
            'email' => trim($email_match[1] ?? 'N/A'),
            'telephone' => trim(strip_tags($tel_match[1] ?? 'N/A')),
            'sujet' => trim(strip_tags($sujet_match[1] ?? 'Sans sujet')),
            'message' => trim(strip_tags($message_match[1] ?? '')),
            'date' => $file_time,
            'date_formatted' => date('d/m/Y à H:i', $file_time)
        ];
    }
}

$stats_messages = count($messages);
$stats_messages_today = count(array_filter($messages, function($msg) {
    return date('Y-m-d', $msg['date']) === date('Y-m-d');
}));

// Récupérer les professeurs avec leurs matières
$professeurs = $pdo->query("SELECT * FROM users WHERE role = 'teacher' ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);
foreach ($professeurs as &$prof) {
    $matieres_prof = $pdo->prepare("SELECT m.id, m.nom, f.nom AS filiere_nom, n.code AS niveau_code
                                     FROM prof_matieres pm
                                     JOIN matieres m ON pm.matiere_id = m.id
                                     JOIN filieres f ON m.filiere_id = f.id
                                     JOIN niveaux n ON m.niveau_id = n.id
                                     WHERE pm.professeur_id = :professeur_id
                                     ORDER BY m.nom");
    $matieres_prof->execute(['professeur_id' => $prof['id']]);
    $prof['matieres'] = $matieres_prof->fetchAll(PDO::FETCH_ASSOC);
}
unset($prof);

$secretaires = $pdo->query("SELECT * FROM users WHERE role = 'secretary' ORDER BY nom, prenom")->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_etudiants = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$stats_professeurs = count($professeurs);
$stats_secretaires = count($secretaires);
$stats_filieres = count($filieres);
$stats_matieres = count($matieres);

// Si un message a été défini par POST (ajout), ne pas écraser par GET
if (!isset($success) && isset($_GET['success']) && !empty($_GET['success'])) {
    $success = $_GET['success'];
}
if (!isset($error) && isset($_GET['error']) && !empty($_GET['error'])) {
    $error = $_GET['error'];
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
    <link rel="stylesheet" href="admin_dashboard_modern.css">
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
            <a href="#messages" class="nav-item" onclick="showSection('messages')">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <?php if ($stats_messages_today > 0): ?>
                    <span class="badge badge-count"><?= $stats_messages_today ?></span>
                <?php endif; ?>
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
        <?php if (isset($success) && !empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success) ?></span>
                <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error) && !empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
                <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            </div>
        <?php endif; ?>

        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= htmlspecialchars($err) ?></div>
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
                            <th>Matières Enseignées</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($professeurs)): ?>
                            <tr>
                                <td colspan="6" class="empty-state">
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
                                        <div class="matieres-badges">
                                            <?php if (!empty($prof['matieres'])): ?>
                                                <?php foreach ($prof['matieres'] as $mat): ?>
                                                    <span class="badge badge-matiere" title="<?= htmlspecialchars($mat['filiere_nom']) ?> - <?= htmlspecialchars($mat['niveau_code']) ?>">
                                                        <i class="fas fa-book-open"></i>
                                                        <?= htmlspecialchars($mat['nom']) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">Aucune matière assignée</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons-inline">
                                            <button class="btn-icon btn-edit" title="Modifier" 
                                                onclick='editTeacher(<?= $prof['id'] ?>, <?= json_encode([
                                                    "nom" => $prof['nom'],
                                                    "prenom" => $prof['prenom'],
                                                    "email" => $prof['email'],
                                                    "username" => $prof['username'],
                                                    "matieres" => array_column($prof['matieres'], 'id')
                                                ]) ?>)'>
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

            <?php if (empty($filieres)): ?>
                <div class="empty-state-card">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Aucune filière</h3>
                    <p>Commencez par créer votre première filière</p>
                    <button class="btn btn-primary" onclick="openModal('addFiliereModal')">
                        <i class="fas fa-plus"></i> Créer une filière
                    </button>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php 
                    $colors = ['blue', 'green', 'purple', 'orange', 'pink', 'teal'];
                    foreach ($filieres as $index => $filiere): 
                        $color = $colors[$index % count($colors)];
                    ?>
                        <div class="card card-<?= $color ?>">
                            <div class="card-icon card-icon-<?= $color ?>">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="card-content">
                                <h3><?= htmlspecialchars($filiere['nom']) ?></h3>
                                <p><i class="fas fa-hashtag"></i> ID: <?= $filiere['id'] ?></p>
                            </div>
                            <div class="card-actions">
                                <button class="btn-icon btn-edit" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" title="Supprimer" onclick="deleteItem('filiere', <?= $filiere['id'] ?>, '<?= htmlspecialchars($filiere['nom']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Niveaux Section -->
        <div id="niveaux-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-layer-group"></i> Gestion des Niveaux</h2>
                <button class="btn btn-primary" onclick="openModal('addNiveauModal')">
                    <i class="fas fa-plus"></i> Nouveau Niveau
                </button>
            </div>

            <?php if (empty($niveaux)): ?>
                <div class="empty-state-card">
                    <i class="fas fa-layer-group"></i>
                    <h3>Aucun niveau</h3>
                    <p>Commencez par créer votre premier niveau</p>
                    <button class="btn btn-primary" onclick="openModal('addNiveauModal')">
                        <i class="fas fa-plus"></i> Créer un niveau
                    </button>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php 
                    $colors = ['teal', 'indigo', 'rose', 'emerald', 'amber', 'violet'];
                    foreach ($niveaux as $index => $niveau): 
                        $color = $colors[$index % count($colors)];
                    ?>
                        <div class="card card-<?= $color ?>">
                            <div class="card-icon card-icon-<?= $color ?>">
                                <i class="fas fa-layer-group"></i>
                            </div>
                            <div class="card-content">
                                <h3><?= htmlspecialchars($niveau['code']) ?></h3>
                                <p><i class="fas fa-hashtag"></i> ID: <?= $niveau['id'] ?></p>
                            </div>
                            <div class="card-actions">
                                <button class="btn-icon btn-edit" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" title="Supprimer" onclick="deleteItem('niveau', <?= $niveau['id'] ?>, '<?= htmlspecialchars($niveau['code']) ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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

        <!-- Messages Section -->
        <div id="messages-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-envelope"></i> Messages de Contact</h2>
                <div class="messages-stats">
                    <span class="badge badge-primary"><i class="fas fa-envelope"></i> Total: <?= $stats_messages ?></span>
                    <span class="badge badge-success"><i class="fas fa-calendar-day"></i> Aujourd'hui: <?= $stats_messages_today ?></span>
                </div>
            </div>

            <?php if (empty($messages)): ?>
                <div class="empty-state-card">
                    <i class="fas fa-inbox"></i>
                    <h3>Aucun message</h3>
                    <p>Vous n'avez reçu aucun message de contact pour le moment</p>
                </div>
            <?php else: ?>
                <div class="messages-grid">
                    <?php foreach ($messages as $msg): ?>
                        <div class="message-card" onclick="openMessageModal(<?= htmlspecialchars(json_encode($msg)) ?>)">
                            <div class="message-card-header">
                                <div class="message-sender">
                                    <div class="sender-avatar">
                                        <?= strtoupper(substr($msg['nom'], 0, 1)) ?>
                                    </div>
                                    <div class="sender-info">
                                        <h4><?= htmlspecialchars($msg['nom']) ?></h4>
                                        <span class="sender-email"><?= htmlspecialchars($msg['email']) ?></span>
                                    </div>
                                </div>
                                <div class="message-date">
                                    <i class="fas fa-clock"></i>
                                    <?= $msg['date_formatted'] ?>
                                </div>
                            </div>
                            <div class="message-card-body">
                                <div class="message-subject">
                                    <i class="fas fa-tag"></i>
                                    <?= htmlspecialchars($msg['sujet']) ?>
                                </div>
                                <div class="message-preview">
                                    <?= htmlspecialchars(mb_substr($msg['message'], 0, 150)) ?><?= mb_strlen($msg['message']) > 150 ? '...' : '' ?>
                                </div>
                            </div>
                            <div class="message-card-footer">
                                <?php if ($msg['telephone'] !== 'N/A'): ?>
                                    <span class="message-meta">
                                        <i class="fas fa-phone"></i>
                                        <?= htmlspecialchars($msg['telephone']) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="message-action">
                                    <i class="fas fa-eye"></i> Voir plus
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modals -->
    <!-- Message Detail Modal -->
    <div id="messageDetailModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2><i class="fas fa-envelope-open"></i> Détails du Message</h2>
                <button class="modal-close" onclick="closeModal('messageDetailModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="message-detail">
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fas fa-user"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Nom</span>
                            <span class="detail-value" id="modal_nom"></span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fas fa-envelope"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Email</span>
                            <a href="#" class="detail-value detail-link" id="modal_email"></a>
                        </div>
                    </div>
                    <div class="detail-row" id="phone_row">
                        <div class="detail-icon"><i class="fas fa-phone"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Téléphone</span>
                            <span class="detail-value" id="modal_telephone"></span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fas fa-tag"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Sujet</span>
                            <span class="detail-value" id="modal_sujet"></span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-icon"><i class="fas fa-clock"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Date</span>
                            <span class="detail-value" id="modal_date"></span>
                        </div>
                    </div>
                    <div class="detail-row detail-message">
                        <div class="detail-icon"><i class="fas fa-comment-alt"></i></div>
                        <div class="detail-content">
                            <span class="detail-label">Message</span>
                            <div class="detail-value message-full" id="modal_message"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" onclick="replyToEmail()">
                    <i class="fas fa-reply"></i> Répondre par Email
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('messageDetailModal')">
                    <i class="fas fa-times"></i> Fermer
                </button>
            </div>
        </div>
    </div>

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
                <div class="form-group">
                    <label><i class="fas fa-book-open"></i> Matières Enseignées</label>
                    <div class="matieres-select">
                        <?php foreach ($matieres as $mat): ?>
                            <div class="matiere-option">
                                <input type="checkbox" 
                                       name="teacher_matieres[]" 
                                       value="<?= $mat['id'] ?>" 
                                       id="add_mat_<?= $mat['id'] ?>">
                                <label for="add_mat_<?= $mat['id'] ?>">
                                    <strong><?= htmlspecialchars($mat['nom']) ?></strong>
                                    <span class="matiere-details">
                                        <?= htmlspecialchars($mat['filiere_nom']) ?> - <?= htmlspecialchars($mat['niveau_code']) ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (empty($matieres)): ?>
                        <p class="text-muted">Aucune matière disponible. Veuillez d'abord créer des matières.</p>
                    <?php endif; ?>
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
    
    <!-- Theme Toggle Button -->
    <button class="theme-toggle" onclick="toggleTheme()" id="themeToggle" title="Basculer le thème">
        <i class="fas fa-moon" id="themeIcon"></i>
    </button>

    <!-- Edit Teacher Modal -->
    <div id="editTeacherModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Modifier le Professeur</h2>
                <button class="modal-close" onclick="closeModal('editTeacherModal')">&times;</button>
            </div>
            <form method="POST" class="modal-form">
                <input type="hidden" name="teacher_id" id="edit_teacher_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nom *</label>
                        <input type="text" name="edit_teacher_nom" id="edit_teacher_nom" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Prénom *</label>
                        <input type="text" name="edit_teacher_prenom" id="edit_teacher_prenom" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" name="edit_teacher_email" id="edit_teacher_email" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-user-circle"></i> Username *</label>
                        <input type="text" name="edit_teacher_username" id="edit_teacher_username" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Nouveau Mot de passe</label>
                    <input type="password" name="edit_teacher_password" id="edit_teacher_password" minlength="6">
                    <small>Laissez vide pour garder le mot de passe actuel</small>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-book-open"></i> Matières Enseignées</label>
                    <div class="matieres-select">
                        <?php foreach ($matieres as $mat): ?>
                            <div class="matiere-option">
                                <input type="checkbox" 
                                       name="edit_teacher_matieres[]" 
                                       value="<?= $mat['id'] ?>" 
                                       id="edit_mat_<?= $mat['id'] ?>">
                                <label for="edit_mat_<?= $mat['id'] ?>">
                                    <strong><?= htmlspecialchars($mat['nom']) ?></strong>
                                    <span class="matiere-details">
                                        <?= htmlspecialchars($mat['filiere_nom']) ?> - <?= htmlspecialchars($mat['niveau_code']) ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (empty($matieres)): ?>
                        <p class="text-muted">Aucune matière disponible. Veuillez d'abord créer des matières.</p>
                    <?php endif; ?>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editTeacherModal')">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                    <button type="submit" name="edit_teacher" class="btn btn-primary">
                        <i class="fas fa-save"></i> Enregistrer les modifications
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
