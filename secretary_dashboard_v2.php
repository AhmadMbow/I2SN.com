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
    try {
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
        } elseif (strlen($password) < 6) {
            $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
        } else {
            // Vérifier si le username ou email existe déjà
            $check = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email");
            $check->execute(['username' => $username, 'email' => $email]);
            
            if ($check->rowCount() > 0) {
                $errors[] = "Ce nom d'utilisateur ou email existe déjà.";
            } else {
                $pdo->beginTransaction();
                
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
                
                $pdo->commit();
                $success = "Étudiant inscrit avec succès !";
            }
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Erreur lors de l'inscription : " . $e->getMessage();
    }
}

// ========== GESTION DES ANNONCES ==========
if (isset($_POST['add_annonce'])) {
    try {
        $titre = trim($_POST['annonce_titre']);
        $contenu = trim($_POST['annonce_contenu']);
        
        if (empty($titre) || empty($contenu)) {
            $errors[] = "Le titre et le contenu de l'annonce sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu) 
                                  VALUES (:titre, :contenu)");
            $stmt->execute([
                'titre' => $titre,
                'contenu' => $contenu
            ]);
            $success = "Annonce ajoutée avec succès !";
        }
    } catch (Exception $e) {
        $errors[] = "Erreur lors de l'ajout de l'annonce : " . $e->getMessage();
    }
}

if (isset($_POST['edit_annonce'])) {
    try {
        $annonce_id = intval($_POST['annonce_id']);
        $titre = trim($_POST['edit_annonce_titre']);
        $contenu = trim($_POST['edit_annonce_contenu']);
        
        if (empty($titre) || empty($contenu)) {
            $errors[] = "Le titre et le contenu sont obligatoires.";
        } else {
            $stmt = $pdo->prepare("UPDATE annonces SET titre = :titre, contenu = :contenu 
                                  WHERE id = :id");
            $stmt->execute([
                'titre' => $titre,
                'contenu' => $contenu,
                'id' => $annonce_id
            ]);
            $success = "Annonce modifiée avec succès !";
        }
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la modification : " . $e->getMessage();
    }
}

if (isset($_GET['delete_annonce'])) {
    try {
        $annonce_id = intval($_GET['delete_annonce']);
        $pdo->prepare("DELETE FROM annonces WHERE id = :id")->execute(['id' => $annonce_id]);
        header('Location: secretary_dashboard_v2.php?success=' . urlencode("Annonce supprimée."));
        exit;
    } catch (Exception $e) {
        $errors[] = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ========== SUPPRESSIONS ÉTUDIANTS ==========
if (isset($_GET['delete_student'])) {
    try {
        $student_id = intval($_GET['delete_student']);
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM etudiants WHERE user_id = :id")->execute(['id' => $student_id]);
        $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'student'")->execute(['id' => $student_id]);
        $pdo->commit();
        header('Location: secretary_dashboard_v2.php?success=' . urlencode("Étudiant supprimé."));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ========== RÉCUPÉRATION DES DONNÉES ==========
try {
    // Récupérer les filières et niveaux pour les formulaires
    $filieres = $pdo->query("SELECT * FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    $niveaux = $pdo->query("SELECT * FROM niveaux ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);
    $matieres = $pdo->query("SELECT * FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    $semestres = $pdo->query("SELECT * FROM semestres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les étudiants avec leurs informations complètes
    $etudiants = $pdo->query("SELECT u.id, u.nom, u.prenom, u.email, u.username, u.created_at,
                             e.filiere_id, e.niveau_id, 
                             COALESCE(f.nom, 'Non assigné') AS filiere_nom, 
                             COALESCE(n.code, 'N/A') AS niveau_code
                             FROM users u
                             LEFT JOIN etudiants e ON u.id = e.user_id
                             LEFT JOIN filieres f ON e.filiere_id = f.id
                             LEFT JOIN niveaux n ON e.niveau_id = n.id
                             WHERE u.role = 'student'
                             ORDER BY u.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les annonces
    $annonces = $pdo->query("SELECT * FROM annonces ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les notes (READ-ONLY)
    $notes = $pdo->query("SELECT n.id, n.note, n.date_saisie,
                         CONCAT(u.prenom, ' ', u.nom) AS etudiant_nom,
                         m.nom AS matiere_nom,
                         COALESCE(s.nom, 'N/A') AS semestre_nom,
                         COALESCE(f.nom, 'N/A') AS filiere_nom, 
                         COALESCE(niv.code, 'N/A') AS niveau_code
                         FROM notes n
                         JOIN users u ON n.etudiant_id = u.id
                         JOIN matieres m ON n.matiere_id = m.id
                         LEFT JOIN semestres s ON n.semestre_id = s.id
                         LEFT JOIN etudiants e ON u.id = e.user_id
                         LEFT JOIN filieres f ON e.filiere_id = f.id
                         LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                         ORDER BY n.date_saisie DESC
                         LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les emplois du temps
    $emplois = $pdo->query("SELECT e.id, e.jour, e.creneau1, e.creneau2, e.creneau3, e.creneau4,
                           COALESCE(f.nom, 'N/A') AS filiere_nom, 
                           COALESCE(n.code, 'N/A') AS niveau_code,
                           COALESCE(s.nom, 'N/A') AS semestre_nom
                           FROM emplois e
                           LEFT JOIN filieres f ON e.filiere_id = f.id
                           LEFT JOIN niveaux n ON e.niveau_id = n.id
                           LEFT JOIN semestres s ON e.semestre_id = s.id
                           ORDER BY 
                             CASE e.jour
                               WHEN 'lundi' THEN 1
                               WHEN 'mardi' THEN 2
                               WHEN 'mercredi' THEN 3
                               WHEN 'jeudi' THEN 4
                               WHEN 'vendredi' THEN 5
                               WHEN 'samedi' THEN 6
                               ELSE 7
                             END")->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer toutes les personnes (tous les utilisateurs)
    $personnes = $pdo->query("SELECT u.id, u.nom, u.prenom, u.email, u.username, u.role,
                             COALESCE(f.nom, '') AS filiere_nom, 
                             COALESCE(niv.code, '') AS niveau_code
                             FROM users u
                             LEFT JOIN etudiants e ON u.id = e.user_id
                             LEFT JOIN filieres f ON e.filiere_id = f.id
                             LEFT JOIN niveaux niv ON e.niveau_id = niv.id
                             ORDER BY u.role, u.nom")->fetchAll(PDO::FETCH_ASSOC);

    // Calcul des statistiques
    $total_etudiants = count(array_filter($personnes, fn($p) => $p['role'] === 'student'));
    $total_annonces = count($annonces);
    $total_notes = count($notes);
    $total_personnes = count($personnes);

    // Messages de succès dans l'URL
    if (isset($_GET['success'])) {
        $success = $_GET['success'];
    }

} catch (Exception $e) {
    $errors[] = "Erreur lors du chargement des données : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Secrétariat - I2SN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="secretary_dashboard.css">
    <style>
        /* Améliorations esthétiques supplémentaires */
        :root {
            --primary-color: #4f46e5;
            --primary-dark: #4338ca;
            --secondary-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
            --success-color: #10b981;
            --dark-bg: #1e293b;
            --dark-surface: #334155;
            --light-bg: #f8fafc;
            --light-surface: #ffffff;
            --text-dark: #0f172a;
            --text-light: #f1f5f9;
            --border-light: #e2e8f0;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        /* Animations améliorées */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* Cartes de statistiques améliorées */
        .stat-card {
            animation: scaleIn 0.5s ease backwards;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(255,255,255,0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        /* Table améliorée */
        .data-table {
            animation: fadeIn 0.5s ease;
        }

        .data-table tbody tr {
            transition: all 0.2s ease;
        }

        .data-table tbody tr:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.01);
            box-shadow: var(--shadow-md);
        }

        .data-table tbody tr:hover td {
            color: white;
        }

        .data-table tbody tr:hover .badge {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        .data-table tbody tr:hover .btn {
            background: white;
            color: var(--primary-color);
        }

        /* Badge amélioré */
        .badge {
            display: inline-block;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge:hover {
            transform: scale(1.1);
        }

        .badge-primary { background: var(--primary-color); color: white; }
        .badge-success { background: var(--success-color); color: white; }
        .badge-danger { background: var(--danger-color); color: white; }
        .badge-warning { background: var(--warning-color); color: white; }
        .badge-info { background: var(--info-color); color: white; }
        .badge-secondary { background: #6b7280; color: white; }

        /* Boutons améliorés */
        .btn {
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn:active::before {
            width: 300px;
            height: 300px;
        }

        /* Messages améliorés */
        .alert {
            animation: slideInUp 0.5s ease;
            border-left: 4px solid;
            backdrop-filter: blur(10px);
        }

        .alert-success {
            border-color: var(--success-color);
            background: rgba(16, 185, 129, 0.1);
        }

        .alert-danger {
            border-color: var(--danger-color);
            background: rgba(239, 68, 68, 0.1);
        }

        /* Cartes d'annonces améliorées */
        .annonce-card {
            animation: slideInUp 0.5s ease backwards;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }

        .annonce-card:hover {
            transform: translateX(10px);
            box-shadow: var(--shadow-xl);
        }

        /* Sidebar améliorée */
        .sidebar .nav-link {
            transition: all 0.3s ease;
            position: relative;
        }

        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--primary-color);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .sidebar .nav-link:hover::before,
        .sidebar .nav-link.active::before {
            transform: scaleY(1);
        }

        /* Loading state */
        .loading {
            animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        /* Responsive amélioré */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .stat-card {
                animation: fadeIn 0.3s ease;
            }
        }

        /* Scroll personnalisé */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--light-bg);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-dark);
        }

        /* Dark mode scrollbar */
        body.dark-theme ::-webkit-scrollbar-track {
            background: var(--dark-bg);
        }

        /* Effet de focus amélioré */
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Cartes d'action rapide */
        .quick-action-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .quick-action-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: var(--shadow-xl);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-graduation-cap"></i>
                <span>I2SN School</span>
            </div>
            <nav class="sidebar-nav">
                <a href="#dashboard" class="nav-link active" data-section="dashboard">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#etudiants" class="nav-link" data-section="etudiants">
                    <i class="fas fa-user-graduate"></i>
                    <span>Étudiants</span>
                    <span class="badge badge-primary"><?= $total_etudiants ?></span>
                </a>
                <a href="#annonces" class="nav-link" data-section="annonces">
                    <i class="fas fa-bullhorn"></i>
                    <span>Annonces</span>
                    <span class="badge badge-info"><?= $total_annonces ?></span>
                </a>
                <a href="#notes" class="nav-link" data-section="notes">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Notes</span>
                    <span class="badge badge-danger">Lecture</span>
                </a>
                <a href="#emplois" class="nav-link" data-section="emplois">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Emplois du Temps</span>
                </a>
                <a href="#personnes" class="nav-link" data-section="personnes">
                    <i class="fas fa-users"></i>
                    <span>Personnes</span>
                    <span class="badge badge-secondary"><?= $total_personnes ?></span>
                </a>
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-danger btn-block">
                    <i class="fas fa-sign-out-alt"></i>
                    Déconnexion
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <header class="top-header">
                <h1 class="page-title">Dashboard Secrétariat</h1>
                <div class="header-actions">
                    <button class="theme-toggle" id="themeToggle" title="Changer le thème">
                        <i class="fas fa-moon"></i>
                    </button>
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="user-details">
                            <span class="user-name"><?= htmlspecialchars(($_SESSION['prenom'] ?? 'Utilisateur') . ' ' . ($_SESSION['nom'] ?? '')) ?></span>
                            <span class="user-role">Secrétaire</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Messages -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Section Dashboard -->
            <section id="dashboard" class="content-section active">
                <div class="section-header">
                    <h2><i class="fas fa-chart-line"></i> Vue d'ensemble</h2>
                </div>

                <!-- Statistiques -->
                <div class="stats-grid">
                    <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_etudiants ?></div>
                            <div class="stat-label">Étudiants inscrits</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_annonces ?></div>
                            <div class="stat-label">Annonces publiées</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_notes ?></div>
                            <div class="stat-label">Notes enregistrées</div>
                        </div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-details">
                            <div class="stat-value"><?= $total_personnes ?></div>
                            <div class="stat-label">Utilisateurs total</div>
                        </div>
                    </div>
                </div>

                <!-- Actions rapides -->
                <div class="section-header" style="margin-top: 2rem;">
                    <h3><i class="fas fa-bolt"></i> Actions rapides</h3>
                </div>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <div class="quick-action-card card" onclick="showSection('etudiants'); document.getElementById('addStudentBtn').click();">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-user-plus" style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Inscrire un étudiant</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('annonces'); document.getElementById('addAnnonceBtn').click();">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-plus-circle" style="font-size: 2.5rem; color: var(--info-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Nouvelle annonce</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('notes');">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-eye" style="font-size: 2.5rem; color: var(--success-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Consulter les notes</h4>
                        </div>
                    </div>
                    <div class="quick-action-card card" onclick="showSection('emplois');">
                        <div style="text-align: center; padding: 1.5rem;">
                            <i class="fas fa-calendar-check" style="font-size: 2.5rem; color: var(--warning-color); margin-bottom: 1rem;"></i>
                            <h4 style="margin: 0;">Emplois du temps</h4>
                        </div>
                    </div>
                </div>

                <!-- Dernières inscriptions -->
                <div class="section-header" style="margin-top: 2rem;">
                    <h3><i class="fas fa-history"></i> Dernières inscriptions</h3>
                </div>
                <div class="card">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Nom complet</th>
                                <th>Email</th>
                                <th>Filière</th>
                                <th>Niveau</th>
                                <th>Date d'inscription</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $recent_students = array_slice($etudiants, 0, 5);
                            foreach ($recent_students as $etudiant): 
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></td>
                                    <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                    <td><span class="badge badge-primary"><?= htmlspecialchars($etudiant['filiere_nom']) ?></span></td>
                                    <td><span class="badge badge-info"><?= htmlspecialchars($etudiant['niveau_code']) ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($etudiant['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_students)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #9ca3af;">Aucune inscription récente</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Section Étudiants -->
            <section id="etudiants" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-user-graduate"></i> Gestion des Étudiants</h2>
                    <button class="btn btn-primary" id="addStudentBtn" onclick="openModal('addStudentModal')">
                        <i class="fas fa-plus"></i> Inscrire un étudiant
                    </button>
                </div>

                <div class="card">
                    <!-- Barre de recherche -->
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchStudent" class="form-control" placeholder="🔍 Rechercher un étudiant par nom, email ou filière..." onkeyup="filterTable('searchStudent', 'studentsTable')">
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" id="studentsTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom complet</th>
                                    <th>Email</th>
                                    <th>Username</th>
                                    <th>Filière</th>
                                    <th>Niveau</th>
                                    <th>Date d'inscription</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etudiants as $etudiant): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($etudiant['id']) ?></td>
                                        <td><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></td>
                                        <td><?= htmlspecialchars($etudiant['email']) ?></td>
                                        <td><?= htmlspecialchars($etudiant['username']) ?></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($etudiant['filiere_nom']) ?></span></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($etudiant['niveau_code']) ?></span></td>
                                        <td><?= date('d/m/Y', strtotime($etudiant['created_at'])) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-danger" onclick="if(confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ?')) window.location.href='?delete_student=<?= $etudiant['id'] ?>'">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($etudiants)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: #9ca3af;">Aucun étudiant inscrit</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Section Annonces -->
            <section id="annonces" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-bullhorn"></i> Gestion des Annonces</h2>
                    <button class="btn btn-primary" id="addAnnonceBtn" onclick="openModal('addAnnonceModal')">
                        <i class="fas fa-plus"></i> Nouvelle annonce
                    </button>
                </div>

                <div class="annonces-grid">
                    <?php foreach ($annonces as $annonce): ?>
                        <div class="annonce-card card">
                            <div class="annonce-header">
                                <h3><?= htmlspecialchars($annonce['titre']) ?></h3>
                                <span class="badge badge-primary">Annonce</span>
                            </div>
                            <div class="annonce-content">
                                <p><?= nl2br(htmlspecialchars($annonce['contenu'])) ?></p>
                            </div>
                            <div class="annonce-footer">
                                <small><i class="fas fa-calendar"></i> <?= date('d/m/Y à H:i', strtotime($annonce['created_at'])) ?></small>
                                <div>
                                    <button class="btn btn-sm btn-primary" onclick="editAnnonce(<?= $annonce['id'] ?>, '<?= htmlspecialchars(addslashes($annonce['titre'])) ?>', '<?= htmlspecialchars(addslashes($annonce['contenu'])) ?>')">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="if(confirm('Supprimer cette annonce ?')) window.location.href='?delete_annonce=<?= $annonce['id'] ?>'">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (empty($annonces)): ?>
                        <div class="card" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-bullhorn" style="font-size: 4rem; color: #d1d5db; margin-bottom: 1rem;"></i>
                            <p style="color: #9ca3af;">Aucune annonce publiée</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Section Notes (READ-ONLY) -->
            <section id="notes" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-clipboard-list"></i> Consultation des Notes</h2>
                    <span class="badge badge-danger" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <i class="fas fa-eye"></i> Lecture seule
                    </span>
                </div>

                <div class="card">
                    <!-- Barre de recherche -->
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchNote" class="form-control" placeholder="🔍 Rechercher par étudiant, matière ou filière..." onkeyup="filterTable('searchNote', 'notesTable')">
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" id="notesTable">
                            <thead>
                                <tr>
                                    <th>Étudiant</th>
                                    <th>Filière</th>
                                    <th>Niveau</th>
                                    <th>Matière</th>
                                    <th>Semestre</th>
                                    <th>Note</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notes as $note): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($note['etudiant_nom']) ?></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($note['filiere_nom']) ?></span></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($note['niveau_code']) ?></span></td>
                                        <td><?= htmlspecialchars($note['matiere_nom']) ?></td>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($note['semestre_nom']) ?></span></td>
                                        <td>
                                            <span class="badge <?= $note['note'] >= 10 ? 'badge-success' : 'badge-danger' ?>" style="font-size: 1rem; padding: 0.5rem 0.75rem;">
                                                <?= number_format($note['note'], 2) ?>/20
                                            </span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($note['date_saisie'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($notes)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: #9ca3af;">Aucune note enregistrée</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Section Emplois du Temps -->
            <section id="emplois" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-calendar-alt"></i> Emplois du Temps</h2>
                </div>

                <div class="card">
                    <!-- Barre de recherche -->
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchEmploi" class="form-control" placeholder="🔍 Rechercher par jour, filière ou niveau..." onkeyup="filterTable('searchEmploi', 'emploisTable')">
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" id="emploisTable">
                            <thead>
                                <tr>
                                    <th>Jour</th>
                                    <th>Filière</th>
                                    <th>Niveau</th>
                                    <th>Semestre</th>
                                    <th>Créneau 1 (8h-10h)</th>
                                    <th>Créneau 2 (10h-12h)</th>
                                    <th>Créneau 3 (14h-16h)</th>
                                    <th>Créneau 4 (16h-18h)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emplois as $emploi): ?>
                                    <tr>
                                        <td><strong><?= ucfirst(htmlspecialchars($emploi['jour'])) ?></strong></td>
                                        <td><span class="badge badge-primary"><?= htmlspecialchars($emploi['filiere_nom']) ?></span></td>
                                        <td><span class="badge badge-info"><?= htmlspecialchars($emploi['niveau_code']) ?></span></td>
                                        <td><span class="badge badge-secondary"><?= htmlspecialchars($emploi['semestre_nom']) ?></span></td>
                                        <td><?= htmlspecialchars($emploi['creneau1'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($emploi['creneau2'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($emploi['creneau3'] ?? '-') ?></td>
                                        <td><?= htmlspecialchars($emploi['creneau4'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($emplois)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: #9ca3af;">Aucun emploi du temps disponible</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Section Personnes -->
            <section id="personnes" class="content-section">
                <div class="section-header">
                    <h2><i class="fas fa-users"></i> Liste des Personnes</h2>
                </div>

                <div class="card">
                    <!-- Barre de recherche -->
                    <div style="margin-bottom: 1rem;">
                        <input type="text" id="searchPersonne" class="form-control" placeholder="🔍 Rechercher par nom, email ou rôle..." onkeyup="filterTable('searchPersonne', 'personnesTable')">
                    </div>

                    <div class="table-responsive">
                        <table class="data-table" id="personnesTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom complet</th>
                                    <th>Email</th>
                                    <th>Username</th>
                                    <th>Rôle</th>
                                    <th>Informations</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($personnes as $personne): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($personne['id']) ?></td>
                                        <td><?= htmlspecialchars($personne['prenom'] . ' ' . $personne['nom']) ?></td>
                                        <td><?= htmlspecialchars($personne['email']) ?></td>
                                        <td><?= htmlspecialchars($personne['username']) ?></td>
                                        <td>
                                            <?php
                                            $role_badges = [
                                                'student' => ['class' => 'badge-primary', 'icon' => 'user-graduate', 'text' => 'Étudiant'],
                                                'teacher' => ['class' => 'badge-success', 'icon' => 'chalkboard-teacher', 'text' => 'Professeur'],
                                                'secretary' => ['class' => 'badge-info', 'icon' => 'user-tie', 'text' => 'Secrétaire'],
                                                'admin' => ['class' => 'badge-danger', 'icon' => 'user-shield', 'text' => 'Administrateur']
                                            ];
                                            $badge = $role_badges[$personne['role']] ?? ['class' => 'badge-secondary', 'icon' => 'user', 'text' => 'Autre'];
                                            ?>
                                            <span class="badge <?= $badge['class'] ?>">
                                                <i class="fas fa-<?= $badge['icon'] ?>"></i> <?= $badge['text'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($personne['role'] === 'student' && $personne['filiere_nom']): ?>
                                                <span class="badge badge-primary"><?= htmlspecialchars($personne['filiere_nom']) ?></span>
                                                <span class="badge badge-info"><?= htmlspecialchars($personne['niveau_code']) ?></span>
                                            <?php else: ?>
                                                <span style="color: #9ca3af;">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($personnes)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #9ca3af;">Aucune personne enregistrée</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal Ajouter Étudiant -->
    <div id="addStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Inscrire un nouvel étudiant</h2>
                <span class="close" onclick="closeModal('addStudentModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nom *</label>
                            <input type="text" name="student_nom" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Prénom *</label>
                            <input type="text" name="student_prenom" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Email *</label>
                            <input type="email" name="student_email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-user-circle"></i> Username *</label>
                            <input type="text" name="student_username" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Mot de passe *</label>
                        <input type="password" name="student_password" class="form-control" required minlength="6">
                        <small style="color: #6b7280;">Minimum 6 caractères</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="fas fa-graduation-cap"></i> Filière</label>
                            <select name="student_filiere" class="form-control">
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $filiere): ?>
                                    <option value="<?= $filiere['id'] ?>"><?= htmlspecialchars($filiere['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-layer-group"></i> Niveau</label>
                            <select name="student_niveau" class="form-control">
                                <option value="">Sélectionner un niveau</option>
                                <?php foreach ($niveaux as $niveau): ?>
                                    <option value="<?= $niveau['id'] ?>"><?= htmlspecialchars($niveau['code']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addStudentModal')">Annuler</button>
                    <button type="submit" name="add_student" class="btn btn-primary">
                        <i class="fas fa-save"></i> Inscrire
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Ajouter Annonce -->
    <div id="addAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-bullhorn"></i> Nouvelle annonce</h2>
                <span class="close" onclick="closeModal('addAnnonceModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Titre *</label>
                        <input type="text" name="annonce_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Contenu *</label>
                        <textarea name="annonce_contenu" class="form-control" rows="6" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addAnnonceModal')">Annuler</button>
                    <button type="submit" name="add_annonce" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Publier
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modifier Annonce -->
    <div id="editAnnonceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier l'annonce</h2>
                <span class="close" onclick="closeModal('editAnnonceModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="annonce_id" id="edit_annonce_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label><i class="fas fa-heading"></i> Titre *</label>
                        <input type="text" name="edit_annonce_titre" id="edit_annonce_titre" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-align-left"></i> Contenu *</label>
                        <textarea name="edit_annonce_contenu" id="edit_annonce_contenu" class="form-control" rows="6" required></textarea>
                    </div>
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
        // Navigation entre sections
        function showSection(sectionId) {
            // Masquer toutes les sections
            document.querySelectorAll('.content-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Retirer la classe active de tous les liens
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Afficher la section sélectionnée
            document.getElementById(sectionId).classList.add('active');
            
            // Activer le lien correspondant
            document.querySelector(`[data-section="${sectionId}"]`).classList.add('active');
            
            // Mettre à jour l'URL sans recharger
            history.pushState(null, null, `#${sectionId}`);
        }

        // Gérer les clics sur les liens de navigation
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const sectionId = link.getAttribute('data-section');
                showSection(sectionId);
            });
        });

        // Charger la section depuis l'URL au chargement
        window.addEventListener('load', () => {
            const hash = window.location.hash.slice(1);
            if (hash && document.getElementById(hash)) {
                showSection(hash);
            }
        });

        // Gestion du thème
        const themeToggle = document.getElementById('themeToggle');
        const body = document.body;

        // Charger le thème sauvegardé
        const savedTheme = localStorage.getItem('theme') || 'light';
        if (savedTheme === 'dark') {
            body.classList.add('dark-theme');
            themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-theme');
            const isDark = body.classList.contains('dark-theme');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
        });

        // Gestion des modaux
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Fermer le modal en cliquant à l'extérieur
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }

        // Fonction pour éditer une annonce
        function editAnnonce(id, titre, contenu) {
            document.getElementById('edit_annonce_id').value = id;
            document.getElementById('edit_annonce_titre').value = titre;
            document.getElementById('edit_annonce_contenu').value = contenu;
            openModal('editAnnonceModal');
        }

        // Fonction de recherche dans les tableaux
        function filterTable(inputId, tableId) {
            const input = document.getElementById(inputId);
            const filter = input.value.toUpperCase();
            const table = document.getElementById(tableId);
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                let td = tr[i].getElementsByTagName('td');
                let found = false;
                
                for (let j = 0; j < td.length; j++) {
                    if (td[j]) {
                        let txtValue = td[j].textContent || td[j].innerText;
                        if (txtValue.toUpperCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                }
                
                tr[i].style.display = found ? '' : 'none';
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);

        // Confirmation avant suppression
        document.querySelectorAll('[onclick*="delete"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                if (!confirm('Êtes-vous sûr de vouloir effectuer cette suppression ?')) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            });
        });
    </script>
</body>
</html>
