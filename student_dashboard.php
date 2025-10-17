<?php
session_start();
require 'config.php';

$now = new DateTime();

// Vérifie que l'utilisateur est connecté et est étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: Etudiants.php');
    exit;
}

$etudiant_id = $_SESSION['user_id'];

// Récupérer infos étudiant
$stmt = $pdo->prepare("SELECT u.nom, u.prenom, u.email, e.id as etudiant_table_id, e.filiere_id, e.niveau_id 
                       FROM users u 
                       JOIN etudiants e ON u.id = e.user_id 
                       WHERE u.id = :id");
$stmt->execute(['id' => $etudiant_id]);
$etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etudiant) {
    die("Erreur : étudiant non trouvé.");
}

// ID de l'étudiant dans la table etudiants (pour les absences et notes)
$etudiant_table_id = (int)$etudiant['etudiant_table_id'];

$filiere_id = (int)$etudiant['filiere_id'];
$niveau_id = (int)$etudiant['niveau_id'];

if ($filiere_id === 0 || $niveau_id === 0) {
    die("Erreur : filière ou niveau non défini pour cet étudiant.");
}

// Récupérer noms filière et niveau
$stmt = $pdo->prepare("SELECT nom FROM filieres WHERE id = :id");
$stmt->execute(['id' => $filiere_id]);
$filiere_nom = $stmt->fetchColumn() ?: 'Filière inconnue';

$stmt = $pdo->prepare("SELECT code FROM niveaux WHERE id = :id");
$stmt->execute(['id' => $niveau_id]);
$niveau_nom = $stmt->fetchColumn() ?: 'Niveau inconnu';

// Compter messages non lus
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages 
                       WHERE receiver_filiere_id = :filiere 
                       AND receiver_niveau_id = :niveau 
                       AND lu = FALSE");
$stmt->execute(['filiere' => $filiere_id, 'niveau' => $niveau_id]);
$nb_non_lus = $stmt->fetchColumn();

// Emploi du temps avec la nouvelle structure
$stmt = $pdo->prepare("
    SELECT 
        ec.id,
        ec.jour,
        ec.heure_debut,
        ec.heure_fin,
        ec.salle,
        ec.type_cours,
        ec.couleur,
        m.nom AS matiere_nom,
        COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Non assigné') AS professeur_nom
    FROM emplois_creneaux ec
    LEFT JOIN matieres m ON ec.matiere_id = m.id
    LEFT JOIN users u ON ec.professeur_id = u.id AND u.role = 'teacher'
    WHERE ec.filiere_id = :filiere 
    AND ec.niveau_id = :niveau
    ORDER BY 
        CASE ec.jour
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
            WHEN 'Dimanche' THEN 7
            ELSE 8
        END,
        ec.heure_debut
");
$stmt->execute(['filiere' => $filiere_id, 'niveau' => $niveau_id]);
$emplois = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Annonces récentes
$stmt = $pdo->query("SELECT titre, contenu, date_publication 
                     FROM annonces 
                     ORDER BY date_publication DESC 
                     LIMIT 5");
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Absences par matière
$stmt = $pdo->prepare("
    SELECT m.nom AS matiere, COUNT(p.id) AS nb_absences
    FROM presences p
    JOIN matieres m ON m.id = p.matiere_id
    WHERE p.etudiant_id = :etudiant_table_id AND p.statut = 'absent'
    GROUP BY m.nom
    ORDER BY nb_absences DESC
");
$stmt->execute(['etudiant_table_id' => $etudiant_table_id]);
$absences = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total absences
$total_absences = array_sum(array_column($absences, 'nb_absences'));

// Récupérer toutes les absences avec dates
$stmt = $pdo->prepare("
    SELECT m.nom AS matiere, p.date, p.statut
    FROM presences p
    JOIN matieres m ON m.id = p.matiere_id
    WHERE p.etudiant_id = :etudiant_table_id AND p.statut = 'absent'
    ORDER BY p.date DESC
");
$stmt->execute(['etudiant_table_id' => $etudiant_table_id]);
$absences_detail = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques notes
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_notes, 
           AVG(note) as moyenne,
           MIN(note) as min_note,
           MAX(note) as max_note
    FROM notes
    WHERE etudiant_id = :etudiant_id
");
$stmt->execute(['etudiant_id' => $etudiant_id]);
$stats_notes = $stmt->fetch(PDO::FETCH_ASSOC);

// Notes récentes
$stmt = $pdo->prepare("
    SELECT m.nom as matiere, n.note, s.nom as semestre, n.date_saisie
    FROM notes n
    JOIN matieres m ON n.matiere_id = m.id
    JOIN semestres s ON n.semestre_id = s.id
    WHERE n.etudiant_id = :etudiant_id
    ORDER BY n.date_saisie DESC
    LIMIT 5
");
$stmt->execute(['etudiant_id' => $etudiant_id]);
$notes_recentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Étudiant - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="student_dashboard_modern.css">
    <script src="student_dashboard.js" defer></script>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <img src="logo.webp" alt="I2SN Logo" class="sidebar-logo">
            <h2>I2SN Étudiant</h2>
            <button class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <nav class="sidebar-nav">
            <a href="#dashboard" class="nav-item active" onclick="showSection('dashboard')">
                <i class="fas fa-home"></i>
                <span>Accueil</span>
            </a>
            <a href="#emploi" class="nav-item" onclick="showSection('emploi')">
                <i class="fas fa-calendar-alt"></i>
                <span>Emploi du Temps</span>
            </a>
            <a href="#notes" class="nav-item" onclick="showSection('notes')">
                <i class="fas fa-graduation-cap"></i>
                <span>Mes Notes</span>
            </a>
            <a href="#absences" class="nav-item" onclick="showSection('absences')">
                <i class="fas fa-user-clock"></i>
                <span>Mes Absences</span>
                <?php if ($total_absences > 0): ?>
                    <span class="badge"><?= $total_absences ?></span>
                <?php endif; ?>
            </a>
            <a href="#messages" class="nav-item" onclick="showSection('messages')">
                <i class="fas fa-envelope"></i>
                <span>Messages</span>
                <?php if ($nb_non_lus > 0): ?>
                    <span class="badge"><?= $nb_non_lus ?></span>
                <?php endif; ?>
            </a>
            <a href="#annonces" class="nav-item" onclick="showSection('annonces')">
                <i class="fas fa-bullhorn"></i>
                <span>Annonces</span>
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
                <h1 id="page-title">Espace Étudiant</h1>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></span>
                        <span class="user-role"><?= htmlspecialchars($filiere_nom . ' - ' . $niveau_nom) ?></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Dashboard Section -->
        <div id="dashboard-section" class="content-section active">
            <div class="welcome-card">
                <div class="welcome-content">
                    <h2>👋 Bienvenue, <?= htmlspecialchars($etudiant['prenom']) ?> !</h2>
                    <p>Consultez votre emploi du temps, vos notes, absences et messages</p>
                </div>
                <div class="welcome-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card stat-blue">
                    <div class="stat-icon"><i class="fas fa-clipboard-check"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_notes['total_notes'] ?? 0 ?></h3>
                        <p>Notes saisies</p>
                    </div>
                </div>

                <div class="stat-card stat-green">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-details">
                        <h3><?= $stats_notes['moyenne'] ? number_format($stats_notes['moyenne'], 2) : '0.00' ?></h3>
                        <p>Moyenne générale</p>
                    </div>
                </div>

                <div class="stat-card stat-orange">
                    <div class="stat-icon"><i class="fas fa-user-times"></i></div>
                    <div class="stat-details">
                        <h3><?= $total_absences ?></h3>
                        <p>Total absences</p>
                    </div>
                </div>

                <div class="stat-card stat-purple">
                    <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                    <div class="stat-details">
                        <h3><?= $nb_non_lus ?></h3>
                        <p>Messages non lus</p>
                    </div>
                </div>
            </div>

            <!-- Notes récentes -->
            <div class="section-card">
                <h2><i class="fas fa-star"></i> Dernières Notes</h2>
                <?php if (empty($notes_recentes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard"></i>
                        <p>Aucune note disponible</p>
                    </div>
                <?php else: ?>
                    <div class="notes-recent-grid">
                        <?php foreach ($notes_recentes as $note): ?>
                            <div class="note-recent-card">
                                <div class="note-header">
                                    <h3><?= htmlspecialchars($note['matiere']) ?></h3>
                                    <span class="note-badge <?= $note['note'] >= 10 ? 'note-success' : 'note-danger' ?>">
                                        <?= number_format($note['note'], 2) ?>/20
                                    </span>
                                </div>
                                <div class="note-footer">
                                    <span class="badge badge-primary"><?= htmlspecialchars($note['semestre']) ?></span>
                                    <span class="note-date"><?= date('d/m/Y', strtotime($note['date_saisie'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="section-footer">
                    <button onclick="showSection('notes')" class="btn btn-primary">
                        <i class="fas fa-eye"></i> Voir toutes mes notes
                    </button>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="quick-actions">
                <h2><i class="fas fa-bolt"></i> Actions Rapides</h2>
                <div class="action-buttons">
                    <button onclick="showSection('emploi')" class="action-btn btn-blue">
                        <i class="fas fa-calendar"></i> Emploi du Temps
                    </button>
                    <button onclick="showSection('notes')" class="action-btn btn-green">
                        <i class="fas fa-graduation-cap"></i> Mes Notes
                    </button>
                    <button onclick="showSection('absences')" class="action-btn btn-orange">
                        <i class="fas fa-user-clock"></i> Mes Absences
                    </button>
                    <button onclick="showSection('messages')" class="action-btn btn-purple">
                        <i class="fas fa-envelope"></i> Messages
                    </button>
                </div>
            </div>
        </div>

        <!-- Emploi du Temps Section -->
        <div id="emploi-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-calendar-alt"></i> Mon Emploi du Temps</h2>
                <div class="emploi-info">
                    <span class="badge badge-primary"><?= htmlspecialchars($filiere_nom) ?></span>
                    <span class="badge badge-success"><?= htmlspecialchars($niveau_nom) ?></span>
                </div>
            </div>

            <?php if (empty($emplois)): ?>
                <div class="empty-state-large">
                    <i class="fas fa-calendar-times"></i>
                    <h3>Aucun cours programmé</h3>
                    <p>Votre emploi du temps sera bientôt disponible</p>
                </div>
            <?php else: ?>
                <?php
                // Regrouper les cours par jour
                $jours_semaine = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
                $cours_par_jour = [];
                foreach ($jours_semaine as $jour) {
                    $cours_par_jour[$jour] = [];
                }
                
                foreach ($emplois as $emploi) {
                    $jour = $emploi['jour'];
                    if (isset($cours_par_jour[$jour])) {
                        $cours_par_jour[$jour][] = $emploi;
                    }
                }
                
                // Détecter le jour actuel
                $jour_actuel = date('N'); // 1 (lundi) à 7 (dimanche)
                $nom_jour_actuel = $jour_actuel <= 6 ? $jours_semaine[$jour_actuel - 1] : '';
                $heure_actuelle = date('H:i:00');
                
                // Générer un code couleur unique par matière
                $matieres_uniques = array_unique(array_column($emplois, 'matiere_nom'));
                $couleurs = [
                    '#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', 
                    '#ec4899', '#06b6d4', '#84cc16', '#f97316', '#6366f1'
                ];
                $couleurs_matieres = [];
                $idx = 0;
                foreach ($matieres_uniques as $mat) {
                    if ($mat) {
                        $couleurs_matieres[$mat] = $couleurs[$idx % count($couleurs)];
                        $idx++;
                    }
                }
                ?>
                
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
                            foreach ($emplois as $emploi) {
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
                                        if (isset($cours_par_jour[$jour])) {
                                            foreach ($cours_par_jour[$jour] as $c) {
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
                                                     style="background: <?= isset($cours['couleur']) && $cours['couleur'] ? $cours['couleur'] : (isset($couleurs_matieres[$cours['matiere_nom']]) ? $couleurs_matieres[$cours['matiere_nom']] : '#3b82f6') ?>;">
                                                    <?php if ($is_current_course): ?>
                                                        <span class="pulse-dot"></span>
                                                    <?php endif; ?>
                                                    <div style="font-weight: 600; margin-bottom: 0.25rem;">
                                                        <?= htmlspecialchars($cours['matiere_nom']) ?>
                                                    </div>
                                                    <div style="font-size: 0.75rem; opacity: 0.9;">
                                                        <i class="fas fa-chalkboard-teacher"></i> <?= htmlspecialchars($cours['professeur_nom']) ?>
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
                        if (empty($cours_par_jour[$jour])) {
                            continue;
                        }
                        
                        $is_today = ($jour === $nom_jour_actuel);
                        $cours_du_jour = $cours_par_jour[$jour];
                        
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
                                    $couleur = isset($cours['couleur']) && $cours['couleur'] ? $cours['couleur'] : (isset($couleurs_matieres[$cours['matiere_nom']]) ? $couleurs_matieres[$cours['matiere_nom']] : '#3b82f6');
                                    ?>
                                    <div class="timeline-item <?= $is_current_course ? 'current-item' : '' ?>" 
                                         style="--timeline-color: <?= $couleur ?>;">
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
                                                        <i class="fas fa-chalkboard-teacher"></i> <?= htmlspecialchars($cours['professeur_nom']) ?>
                                                    </span>
                                                    <span class="badge badge-sm badge-warning">
                                                        <i class="fas fa-door-open"></i> <?= htmlspecialchars($cours['salle']) ?>
                                                    </span>
                                                    <span class="badge badge-sm badge-info">
                                                        <?= htmlspecialchars($cours['type_cours']) ?>
                                                    </span>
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
                <?php if (!empty($couleurs_matieres)): ?>
                    <div class="schedule-legend" style="margin-top: 2rem;">
                        <h4><i class="fas fa-palette"></i> Légende des matières</h4>
                        <div class="legend-items">
                            <?php foreach ($couleurs_matieres as $matiere => $couleur): ?>
                                <div class="legend-item">
                                    <span class="legend-color" style="background: <?= $couleur ?>;"></span>
                                    <span class="legend-label"><?= htmlspecialchars($matiere) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Notes Section -->
        <div id="notes-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-graduation-cap"></i> Mes Notes</h2>
                <a href="notes_etudiant.php" class="btn btn-primary">
                    <i class="fas fa-file-alt"></i> Bulletin Complet
                </a>
            </div>

            <?php if ($stats_notes['total_notes'] > 0): ?>
                <div class="notes-stats">
                    <div class="notes-stat-card">
                        <div class="stat-label">Moyenne</div>
                        <div class="stat-value success"><?= number_format($stats_notes['moyenne'], 2) ?>/20</div>
                    </div>
                    <div class="notes-stat-card">
                        <div class="stat-label">Note Min</div>
                        <div class="stat-value danger"><?= number_format($stats_notes['min_note'], 2) ?>/20</div>
                    </div>
                    <div class="notes-stat-card">
                        <div class="stat-label">Note Max</div>
                        <div class="stat-value success"><?= number_format($stats_notes['max_note'], 2) ?>/20</div>
                    </div>
                    <div class="notes-stat-card">
                        <div class="stat-label">Total Notes</div>
                        <div class="stat-value info"><?= $stats_notes['total_notes'] ?></div>
                    </div>
                </div>

                <div class="notes-recent-grid">
                    <?php foreach ($notes_recentes as $note): ?>
                        <div class="note-card-large">
                            <div class="note-card-header">
                                <div class="note-icon">
                                    <i class="fas fa-book-open"></i>
                                </div>
                                <div class="note-info">
                                    <h3><?= htmlspecialchars($note['matiere']) ?></h3>
                                    <span class="badge badge-primary"><?= htmlspecialchars($note['semestre']) ?></span>
                                </div>
                            </div>
                            <div class="note-score">
                                <span class="score-value <?= $note['note'] >= 10 ? 'success' : 'danger' ?>">
                                    <?= number_format($note['note'], 2) ?>
                                </span>
                                <span class="score-max">/20</span>
                            </div>
                            <div class="note-date">
                                <i class="fas fa-calendar"></i>
                                <?= date('d/m/Y', strtotime($note['date_saisie'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state-large">
                    <i class="fas fa-clipboard"></i>
                    <h3>Aucune note disponible</h3>
                    <p>Vos notes apparaîtront ici une fois saisies par vos professeurs</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Absences Section -->
        <div id="absences-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-user-clock"></i> Mes Absences</h2>
                <div class="absence-total">
                    <span class="badge badge-<?= $total_absences >= 3 ? 'danger' : ($total_absences > 0 ? 'warning' : 'success') ?>">
                        Total: <?= $total_absences ?> absence<?= $total_absences > 1 ? 's' : '' ?>
                    </span>
                </div>
            </div>

            <?php if (empty($absences)): ?>
                <div class="empty-state-large">
                    <i class="fas fa-check-circle"></i>
                    <h3>Aucune absence enregistrée</h3>
                    <p>Continuez comme ça ! Votre assiduité est exemplaire 🎉</p>
                </div>
            <?php else: ?>
                <!-- Résumé par matière -->
                <div class="absences-summary">
                    <h3><i class="fas fa-chart-bar"></i> Résumé par Matière</h3>
                    <div class="absences-grid">
                        <?php foreach ($absences as $abs): ?>
                            <div class="absence-card <?= $abs['nb_absences'] >= 3 ? 'critical' : ($abs['nb_absences'] == 2 ? 'warning' : '') ?>">
                                <div class="absence-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div class="absence-info">
                                    <h4><?= htmlspecialchars($abs['matiere']) ?></h4>
                                    <div class="absence-count">
                                        <span class="count-number"><?= $abs['nb_absences'] ?></span>
                                        <span class="count-text">absence<?= $abs['nb_absences'] > 1 ? 's' : '' ?></span>
                                    </div>
                                </div>
                                <div class="absence-status">
                                    <?php if ($abs['nb_absences'] >= 3): ?>
                                        <span class="status-badge danger">
                                            <i class="fas fa-times-circle"></i> Bloqué
                                        </span>
                                    <?php elseif ($abs['nb_absences'] == 2): ?>
                                        <span class="status-badge warning">
                                            <i class="fas fa-exclamation-triangle"></i> Attention
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge info">
                                            <i class="fas fa-info-circle"></i> OK
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Détail des absences -->
                <?php if (!empty($absences_detail)): ?>
                    <div class="absences-detail">
                        <h3><i class="fas fa-list"></i> Historique des Absences</h3>
                        <div class="absences-timeline">
                            <?php foreach ($absences_detail as $detail): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <strong><?= htmlspecialchars($detail['matiere']) ?></strong>
                                            <span class="timeline-date">
                                                <i class="fas fa-calendar"></i>
                                                <?= !empty($detail['date']) ? date('d/m/Y', strtotime($detail['date'])) : 'Date inconnue' ?>
                                            </span>
                                        </div>
                                        <div class="timeline-status">
                                            <span class="badge badge-danger">
                                                <i class="fas fa-times"></i> Absent
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Avertissement -->
                <?php if ($total_absences >= 2): ?>
                    <div class="alert alert-<?= $total_absences >= 3 ? 'error' : 'warning' ?>">
                        <i class="fas fa-<?= $total_absences >= 3 ? 'times-circle' : 'exclamation-triangle' ?>"></i>
                        <div>
                            <?php if ($total_absences >= 3): ?>
                                <strong>⛔ Attention !</strong> Vous avez atteint 3 absences ou plus dans certaines matières. 
                                Vous risquez d'être bloqué pour les examens de ces matières.
                            <?php else: ?>
                                <strong>⚠️ Avertissement !</strong> Vous avez 2 absences dans certaines matières. 
                                Une absence supplémentaire pourrait vous bloquer pour les examens.
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Messages Section -->
        <div id="messages-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-envelope"></i> Mes Messages</h2>
                <a href="student_messages.php" class="btn btn-primary">
                    <i class="fas fa-inbox"></i> Boîte de réception
                    <?php if ($nb_non_lus > 0): ?>
                        <span class="badge-inline"><?= $nb_non_lus ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="messages-info-card">
                <div class="info-icon">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div class="info-content">
                    <h3>Accédez à votre boîte de réception</h3>
                    <p>Consultez tous les messages de vos professeurs et de l'administration. 
                    Vous avez actuellement <strong><?= $nb_non_lus ?></strong> message<?= $nb_non_lus > 1 ? 's' : '' ?> non lu<?= $nb_non_lus > 1 ? 's' : '' ?>.</p>
                    <a href="student_messages.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-right"></i> Voir mes messages
                    </a>
                </div>
            </div>
        </div>

        <!-- Annonces Section -->
        <div id="annonces-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-bullhorn"></i> Annonces</h2>
            </div>

            <?php if (empty($annonces)): ?>
                <div class="empty-state-large">
                    <i class="fas fa-bullhorn"></i>
                    <h3>Aucune annonce</h3>
                    <p>Les annonces de l'école apparaîtront ici</p>
                </div>
            <?php else: ?>
                <div class="annonces-list">
                    <?php foreach ($annonces as $annonce): 
                        $date_pub = new DateTime($annonce['date_publication']);
                        $interval = $now->diff($date_pub);
                        $jours_diff = (int)$interval->format('%r%a');
                        $is_new = ($jours_diff >= 0 && $jours_diff <= 2);
                    ?>
                        <div class="annonce-card <?= $is_new ? 'new' : '' ?>">
                            <div class="annonce-header">
                                <div class="annonce-icon">
                                    <i class="fas fa-bullhorn"></i>
                                </div>
                                <div class="annonce-title">
                                    <h3><?= htmlspecialchars($annonce['titre']) ?></h3>
                                    <?php if ($is_new): ?>
                                        <span class="badge badge-new">Nouveau</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="annonce-date">
                                <i class="fas fa-calendar"></i>
                                <?= date('d/m/Y à H:i', strtotime($annonce['date_publication'])) ?>
                            </div>
                            <div class="annonce-content">
                                <?= nl2br(htmlspecialchars($annonce['contenu'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="student_dashboard.js"></script>
</body>
</html>
