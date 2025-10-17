<?php
session_start();
require 'config.php';

// Vérifier l'authentification et les permissions
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'secretary'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare("SELECT nom, prenom FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Suppression si demandé
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    try {
        $stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success_message'] = "Annonce supprimée avec succès !";
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
    }
    header("Location: gerer_annonces.php");
    exit;
}

// Récupération des annonces avec filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

$query = "SELECT * FROM annonces WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (titre ILIKE ? OR contenu ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Tri
switch ($sort) {
    case 'date_asc':
        $query .= " ORDER BY created_at ASC";
        break;
    case 'date_desc':
        $query .= " ORDER BY created_at DESC";
        break;
    case 'titre_asc':
        $query .= " ORDER BY titre ASC";
        break;
    case 'titre_desc':
        $query .= " ORDER BY titre DESC";
        break;
    default:
        $query .= " ORDER BY created_at DESC";
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques
$stmt = $pdo->query("SELECT COUNT(*) as total FROM annonces");
$total_annonces = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM annonces WHERE created_at >= NOW() - INTERVAL '7 days'");
$annonces_semaine = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM annonces WHERE created_at >= NOW() - INTERVAL '30 days'");
$annonces_mois = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Annonce la plus récente
$stmt = $pdo->query("SELECT created_at FROM annonces ORDER BY created_at DESC LIMIT 1");
$derniere_annonce = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Annonces - I2SN School</title>
    <link rel="stylesheet" href="gerer_annonces_modern.css">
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
                <div class="user-name"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></div>
                <div class="user-role"><?= $role === 'admin' ? 'Administrateur' : 'Secrétaire' ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= $role === 'admin' ? 'admin_dashboard.php' : 'secretary_dashboard.php' ?>" class="nav-item">
                <i class="fas fa-home"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="gerer_annonces.php" class="nav-item active">
                <i class="fas fa-bullhorn"></i>
                <span>Annonces</span>
            </a>
            <a href="gerer_emplois.php" class="nav-item">
                <i class="fas fa-calendar-alt"></i>
                <span>Emplois du temps</span>
            </a>
            <?php if ($role === 'admin'): ?>
            <a href="gerer_personnes.php" class="nav-item">
                <i class="fas fa-users"></i>
                <span>Utilisateurs</span>
            </a>
            <?php endif; ?>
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
                <h1><i class="fas fa-bullhorn"></i> Gestion des Annonces</h1>
                <p class="subtitle">Créez, modifiez et gérez vos annonces</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="window.location.href='ajouter_annonce.php'">
                    <i class="fas fa-plus"></i> Nouvelle annonce
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-container">
            <div class="stat-card primary">
                <div class="stat-icon">
                    <i class="fas fa-bullhorn"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $total_annonces ?></div>
                    <div class="stat-label">Total annonces</div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $annonces_semaine ?></div>
                    <div class="stat-label">Cette semaine</div>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $annonces_mois ?></div>
                    <div class="stat-label">Ce mois-ci</div>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-value">
                        <?php 
                        if ($derniere_annonce) {
                            $date = new DateTime($derniere_annonce['created_at']);
                            $now = new DateTime();
                            $diff = $now->diff($date);
                            if ($diff->days == 0) {
                                echo "Aujourd'hui";
                            } elseif ($diff->days == 1) {
                                echo "Hier";
                            } else {
                                echo $diff->days . "j";
                            }
                        } else {
                            echo "N/A";
                        }
                        ?>
                    </div>
                    <div class="stat-label">Dernière annonce</div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" class="filters-form" id="filtersForm">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Rechercher une annonce..." 
                           value="<?= htmlspecialchars($search) ?>" id="searchInput">
                </div>

                <div class="filter-group">
                    <label><i class="fas fa-sort"></i> Trier par</label>
                    <select name="sort" id="sortSelect" onchange="this.form.submit()">
                        <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Plus récent</option>
                        <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Plus ancien</option>
                        <option value="titre_asc" <?= $sort === 'titre_asc' ? 'selected' : '' ?>>Titre (A-Z)</option>
                        <option value="titre_desc" <?= $sort === 'titre_desc' ? 'selected' : '' ?>>Titre (Z-A)</option>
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
            <?php if (empty($annonces)): ?>
                <div class="empty-state">
                    <i class="fas fa-bullhorn"></i>
                    <h3>Aucune annonce trouvée</h3>
                    <p>Commencez par créer votre première annonce</p>
                    <button class="btn btn-primary" onclick="window.location.href='ajouter_annonce.php'">
                        <i class="fas fa-plus"></i> Créer une annonce
                    </button>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Contenu</th>
                                <th>Date de création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($annonces as $annonce): ?>
                                <tr>
                                    <td>
                                        <div class="table-title">
                                            <i class="fas fa-bullhorn"></i>
                                            <?= htmlspecialchars($annonce['titre']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="table-content">
                                            <?= nl2br(htmlspecialchars(substr($annonce['contenu'], 0, 100))) ?>
                                            <?= strlen($annonce['contenu']) > 100 ? '...' : '' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="table-date">
                                            <i class="fas fa-calendar"></i>
                                            <?= date('d/m/Y', strtotime($annonce['created_at'])) ?>
                                            <br>
                                            <small><?= date('H:i', strtotime($annonce['created_at'])) ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action btn-view" 
                                                    onclick="viewAnnonce(<?= htmlspecialchars(json_encode($annonce)) ?>)"
                                                    title="Voir">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn-action btn-edit" 
                                                    onclick="window.location.href='modifier_annonce.php?id=<?= $annonce['id'] ?>'"
                                                    title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn-action btn-delete" 
                                                    onclick="deleteAnnonce(<?= $annonce['id'] ?>)"
                                                    title="Supprimer">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
                <?php foreach ($annonces as $annonce): ?>
                    <div class="annonce-card">
                        <div class="card-header">
                            <h3><i class="fas fa-bullhorn"></i> <?= htmlspecialchars($annonce['titre']) ?></h3>
                            <span class="card-date">
                                <i class="fas fa-clock"></i>
                                <?php 
                                $date = new DateTime($annonce['created_at']);
                                $now = new DateTime();
                                $diff = $now->diff($date);
                                if ($diff->days == 0) {
                                    echo "Aujourd'hui " . $date->format('H:i');
                                } elseif ($diff->days == 1) {
                                    echo "Hier " . $date->format('H:i');
                                } else {
                                    echo $date->format('d/m/Y H:i');
                                }
                                ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <p><?= nl2br(htmlspecialchars($annonce['contenu'])) ?></p>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-sm btn-info" 
                                    onclick="viewAnnonce(<?= htmlspecialchars(json_encode($annonce)) ?>)">
                                <i class="fas fa-eye"></i> Voir
                            </button>
                            <button class="btn btn-sm btn-warning" 
                                    onclick="window.location.href='modifier_annonce.php?id=<?= $annonce['id'] ?>'">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-danger" 
                                    onclick="deleteAnnonce(<?= $annonce['id'] ?>)">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script src="gerer_annonces_modern.js"></script>
    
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
