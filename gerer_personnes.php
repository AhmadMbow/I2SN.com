<?php
session_start();
require 'config.php';

// Vérifier l'authentification (admin ou secretary)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'secretary'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Récupérer les informations de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

// Gestion des filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$role_filter = isset($_GET['role_filter']) ? $_GET['role_filter'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'nom_asc';

// Construction de la requête avec filtres
$query = "SELECT id, nom, prenom, email, username, role, created_at FROM users WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (nom ILIKE ? OR prenom ILIKE ? OR email ILIKE ? OR username ILIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

if ($role_filter !== '' && $role_filter !== 'all') {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}

// Tri
switch ($sort) {
    case 'nom_asc':
        $query .= " ORDER BY nom ASC, prenom ASC";
        break;
    case 'nom_desc':
        $query .= " ORDER BY nom DESC, prenom DESC";
        break;
    case 'role_asc':
        $query .= " ORDER BY role ASC, nom ASC";
        break;
    case 'role_desc':
        $query .= " ORDER BY role DESC, nom ASC";
        break;
    case 'date_asc':
        $query .= " ORDER BY created_at ASC";
        break;
    case 'date_desc':
        $query .= " ORDER BY created_at DESC";
        break;
    default:
        $query .= " ORDER BY nom ASC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stats_total = $pdo->query("SELECT COUNT(*) as total FROM users")->fetch()['total'];
$stats_admin = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")->fetch()['total'];
$stats_secretary = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'secretary'")->fetch()['total'];
$stats_teacher = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'")->fetch()['total'];
$stats_student = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'")->fetch()['total'];

// Fonction pour traduire les rôles
function traduireRole($role) {
    $roles = [
        'admin' => 'Administrateur',
        'secretary' => 'Secrétaire',
        'teacher' => 'Professeur',
        'student' => 'Étudiant'
    ];
    return $roles[$role] ?? ucfirst($role);
}

// Fonction pour obtenir la couleur du rôle
function getRoleColor($role) {
    $colors = [
        'admin' => 'danger',
        'secretary' => 'warning',
        'teacher' => 'info',
        'student' => 'success'
    ];
    return $colors[$role] ?? 'secondary';
}

// Fonction pour obtenir l'icône du rôle
function getRoleIcon($role) {
    $icons = [
        'admin' => 'fa-user-shield',
        'secretary' => 'fa-user-tie',
        'teacher' => 'fa-chalkboard-teacher',
        'student' => 'fa-user-graduate'
    ];
    return $icons[$role] ?? 'fa-user';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - I2SN School</title>
    <link rel="stylesheet" href="gerer_personnes_modern.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                <span>I2SN School</span>
            </div>
        </div>

        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($current_user['prenom'] . ' ' . $current_user['nom']) ?></div>
                <div class="user-role"><?= $role === 'admin' ? 'Administrateur' : 'Secrétaire' ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= $role === 'admin' ? 'admin_dashboard.php' : 'secretary_dashboard.php' ?>" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="gerer_personnes.php" class="nav-item active">
                <i class="fas fa-users"></i>
                <span>Utilisateurs</span>
            </a>
            <a href="gerer_annonces.php" class="nav-item">
                <i class="fas fa-bullhorn"></i>
                <span>Annonces</span>
            </a>
            <a href="gerer_emplois.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Emplois du temps</span>
            </a>
            <a href="logout.php" class="nav-item logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="page-header">
            <div>
                <h1><i class="fas fa-users"></i> Gestion des Utilisateurs</h1>
                <p class="subtitle">Gérez les comptes et les permissions</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-export" onclick="exportUsers()">
                    <i class="fas fa-download"></i> Exporter
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats_total ?></div>
                    <div class="stat-label">Total utilisateurs</div>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats_admin ?></div>
                    <div class="stat-label">Administrateurs</div>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats_secretary ?></div>
                    <div class="stat-label">Secrétaires</div>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats_teacher ?></div>
                    <div class="stat-label">Professeurs</div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $stats_student ?></div>
                    <div class="stat-label">Étudiants</div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" class="filters-form" id="filtersForm">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Rechercher par nom, email..." 
                           value="<?= htmlspecialchars($search) ?>" id="searchInput">
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-user-tag"></i> Rôle</label>
                    <select name="role_filter" id="roleFilter" onchange="this.form.submit()">
                        <option value="all" <?= $role_filter === 'all' || $role_filter === '' ? 'selected' : '' ?>>Tous les rôles</option>
                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="secretary" <?= $role_filter === 'secretary' ? 'selected' : '' ?>>Secrétaire</option>
                        <option value="teacher" <?= $role_filter === 'teacher' ? 'selected' : '' ?>>Professeur</option>
                        <option value="student" <?= $role_filter === 'student' ? 'selected' : '' ?>>Étudiant</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> Trier par</label>
                    <select name="sort" id="sortSelect" onchange="this.form.submit()">
                        <option value="nom_asc" <?= $sort === 'nom_asc' ? 'selected' : '' ?>>Nom (A-Z)</option>
                        <option value="nom_desc" <?= $sort === 'nom_desc' ? 'selected' : '' ?>>Nom (Z-A)</option>
                        <option value="role_asc" <?= $sort === 'role_asc' ? 'selected' : '' ?>>Rôle (A-Z)</option>
                        <option value="role_desc" <?= $sort === 'role_desc' ? 'selected' : '' ?>>Rôle (Z-A)</option>
                        <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Plus ancien</option>
                        <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Plus récent</option>
                    </select>
                </div>

                <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                    <i class="fas fa-redo"></i> Réinitialiser
                </button>
            </form>

            <div class="view-toggle">
                <button class="view-btn active" data-view="table" title="Vue tableau">
                    <i class="fas fa-table"></i>
                </button>
                <button class="view-btn" data-view="cards" title="Vue cartes">
                    <i class="fas fa-th-large"></i>
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="content-section table-view">
            <?php if (empty($utilisateurs)): ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h3>Aucun utilisateur trouvé</h3>
                    <p>Aucun utilisateur ne correspond à vos critères de recherche</p>
                    <button class="btn btn-primary" onclick="resetFilters()">
                        <i class="fas fa-redo"></i> Réinitialiser les filtres
                    </button>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th><i class="fas fa-user"></i> Nom complet</th>
                                <th><i class="fas fa-envelope"></i> Email</th>
                                <th><i class="fas fa-id-badge"></i> Nom d'utilisateur</th>
                                <th><i class="fas fa-user-tag"></i> Rôle</th>
                                <th><i class="fas fa-calendar"></i> Inscrit le</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilisateurs as $u): ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <i class="fas <?= getRoleIcon($u['role']) ?>"></i>
                                            </div>
                                            <div>
                                                <div class="user-name-cell">
                                                    <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?= htmlspecialchars($u['email']) ?>" class="email-link">
                                            <?= htmlspecialchars($u['email']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="username-badge">
                                            @<?= htmlspecialchars($u['username']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?= getRoleColor($u['role']) ?>">
                                            <i class="fas <?= getRoleIcon($u['role']) ?>"></i>
                                            <?= traduireRole($u['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="date-cell">
                                            <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" 
                                                    onclick="viewUser(<?= htmlspecialchars(json_encode($u)) ?>)"
                                                    title="Voir">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" 
                                                    onclick="window.location.href='modifier_utilisateur.php?id=<?= $u['id'] ?>'"
                                                    title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($u['id'] != $user_id): ?>
                                            <button class="btn-action btn-delete" 
                                                    onclick="deleteUser(<?= $u['id'] ?>, '<?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>')"
                                                    title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cards View -->
        <div class="content-section cards-view" style="display: none;">
            <div class="cards-container">
                <?php foreach ($utilisateurs as $u): ?>
                    <div class="user-card">
                        <div class="card-header card-header-<?= getRoleColor($u['role']) ?>">
                            <div class="card-avatar">
                                <i class="fas <?= getRoleIcon($u['role']) ?>"></i>
                            </div>
                            <div class="card-badge">
                                <?= traduireRole($u['role']) ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <h3><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h3>
                            <div class="card-info">
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?= htmlspecialchars($u['email']) ?></span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-user"></i>
                                    <span>@<?= htmlspecialchars($u['username']) ?></span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-calendar"></i>
                                    <span>Inscrit le <?= date('d/m/Y', strtotime($u['created_at'])) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-sm btn-info" 
                                    onclick="viewUser(<?= htmlspecialchars(json_encode($u)) ?>)">
                                <i class="fas fa-eye"></i> Voir
                            </button>
                            <button class="btn btn-sm btn-warning" 
                                    onclick="window.location.href='modifier_utilisateur.php?id=<?= $u['id'] ?>'">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <?php if ($u['id'] != $user_id): ?>
                            <button class="btn btn-sm btn-danger" 
                                    onclick="deleteUser(<?= $u['id'] ?>, '<?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>')">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Results Count -->
        <div class="results-info">
            <p><strong><?= count($utilisateurs) ?></strong> utilisateur(s) affiché(s) sur <strong><?= $stats_total ?></strong></p>
        </div>
    </div>

    <script src="gerer_personnes_modern.js"></script>
    
    <?php if (isset($_SESSION['success_message'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Succès !',
            text: '<?= $_SESSION['success_message'] ?>',
            showConfirmButton: false,
            timer: 2000
        });
    </script>
    <?php unset($_SESSION['success_message']); endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Erreur !',
            text: '<?= $_SESSION['error_message'] ?>',
            showConfirmButton: true
        });
    </script>
    <?php unset($_SESSION['error_message']); endif; ?>
</body>
</html>
