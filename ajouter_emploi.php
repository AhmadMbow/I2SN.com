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

$success = false;
$error = '';
$warnings = [];

// Charger les données de base
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$semestres = $pdo->query("SELECT id, nom FROM semestres ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Charger les associations prof-matière
$prof_matieres = $pdo->query("
    SELECT pm.professeur_id, pm.matiere_id, m.nom as matiere_nom, u.nom as prof_nom, u.prenom as prof_prenom
    FROM prof_matieres pm
    JOIN matieres m ON pm.matiere_id = m.id
    JOIN users u ON pm.professeur_id = u.id
    ORDER BY m.nom
")->fetchAll(PDO::FETCH_ASSOC);

$mapProfMatiere = [];
$mapMatiereProf = [];
foreach ($prof_matieres as $pm) {
    $mapProfMatiere[$pm['matiere_id']] = $pm['professeur_id'];
    $mapMatiereProf[$pm['matiere_id']] = $pm['prof_prenom'] . ' ' . $pm['prof_nom'];
}

// Valeurs par défaut
$filiereSelected = $_POST['filiere'] ?? ($_GET['filiere'] ?? '');
$niveauSelected = $_POST['niveau'] ?? ($_GET['niveau'] ?? '');
$jourSelected = $_POST['jour'] ?? '';
$semestreSelected = $_POST['semestre'] ?? '';

$jours_semaine = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$creneaux_horaires = [
    1 => ['label' => 'Créneau 1', 'horaire' => '8h - 10h'],
    2 => ['label' => 'Créneau 2', 'horaire' => '10h - 12h'],
    3 => ['label' => 'Créneau 3', 'horaire' => '14h - 16h'],
    4 => ['label' => 'Créneau 4', 'horaire' => '16h - 18h']
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $filiere = intval($_POST['filiere'] ?? 0);
    $niveau = intval($_POST['niveau'] ?? 0);
    $jour = strtolower(trim($_POST['jour'] ?? ''));
    $semestre = intval($_POST['semestre'] ?? 0);
    
    $creneau1 = intval($_POST['creneau1'] ?? 0);
    $creneau2 = intval($_POST['creneau2'] ?? 0);
    $creneau3 = intval($_POST['creneau3'] ?? 0);
    $creneau4 = intval($_POST['creneau4'] ?? 0);

    // Validation
    if (!$filiere || !$niveau || !$jour) {
        $error = "Veuillez remplir tous les champs obligatoires (filière, niveau, jour).";
    } else {
        // Vérifier si un emploi existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM emplois WHERE filiere_id = ? AND niveau_id = ? AND jour = ?");
        $stmt->execute([$filiere, $niveau, $jour]);
        $exists = $stmt->fetchColumn();

        if ($exists > 0) {
            $error = "Un emploi du temps existe déjà pour cette combinaison (filière, niveau, jour).";
        } else {
            // Vérifier les conflits de professeurs
            $creneaux = [1 => $creneau1, 2 => $creneau2, 3 => $creneau3, 4 => $creneau4];
            $conflits = [];

            foreach ($creneaux as $num_creneau => $matiere_id) {
                if ($matiere_id == 0) continue;

                $professeur_id = $mapProfMatiere[$matiere_id] ?? null;
                if (!$professeur_id) continue;

                // Vérifier si le prof est déjà occupé à ce créneau
                $sql = "
                    SELECT e.*, f.nom as filiere_nom, n.code as niveau_code, m.nom as matiere_nom
                    FROM emplois e
                    JOIN filieres f ON e.filiere_id = f.id
                    JOIN niveaux n ON e.niveau_id = n.id
                    JOIN matieres m ON m.id = e.creneau{$num_creneau}
                    WHERE e.jour = ?
                      AND e.creneau{$num_creneau} IN (
                          SELECT matiere_id FROM prof_matieres WHERE professeur_id = ?
                      )
                      AND NOT (e.filiere_id = ? AND e.niveau_id = ?)
                      AND e.creneau{$num_creneau} != 0
                ";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$jour, $professeur_id, $filiere, $niveau]);
                $conflit = $stmt->fetch();

                if ($conflit) {
                    $nom_matiere = '';
                    foreach ($matieres as $m) {
                        if ($m['id'] == $matiere_id) {
                            $nom_matiere = $m['nom'];
                            break;
                        }
                    }
                    $conflits[] = "Le professeur de <strong>{$nom_matiere}</strong> est déjà occupé le " . ucfirst($jour) . " au créneau {$num_creneau} avec {$conflit['filiere_nom']} - {$conflit['niveau_code']}";
                }
            }

            if (!empty($conflits)) {
                $error = "Conflits détectés :<br>• " . implode("<br>• ", $conflits);
            } else {
                // Insertion
                $stmt = $pdo->prepare("
                    INSERT INTO emplois (filiere_id, niveau_id, jour, creneau1, creneau2, creneau3, creneau4, semestre_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$filiere, $niveau, $jour, $creneau1, $creneau2, $creneau3, $creneau4, $semestre > 0 ? $semestre : null]);

                $_SESSION['success_message'] = "Emploi du temps créé avec succès !";
                header("Location: gerer_emplois.php?filiere=" . urlencode($filiere) . "&niveau=" . urlencode($niveau));
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Emploi du Temps - I2SN</title>
    <link rel="icon" href="logo.webp">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="ajouter_emploi_modern.css">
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
            <h1 id="page-title">Créer un Emploi du Temps</h1>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <span><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></span>
            </div>
        </header>

        <!-- Back Button -->
        <div class="back-button-container">
            <a href="gerer_emplois.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Retour à la liste
            </a>
        </div>

        <!-- Alerts -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <!-- Form Container -->
        <div class="form-container">
            <div class="form-wizard">
                <!-- Step Indicators -->
                <div class="wizard-steps">
                    <div class="step active" data-step="1">
                        <div class="step-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="step-label">Informations</div>
                    </div>
                    <div class="step-line"></div>
                    <div class="step" data-step="2">
                        <div class="step-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="step-label">Créneaux</div>
                    </div>
                    <div class="step-line"></div>
                    <div class="step" data-step="3">
                        <div class="step-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="step-label">Aperçu</div>
                    </div>
                </div>

                <!-- Form -->
                <form method="POST" id="emploiForm" class="emploi-form">
                    <!-- Step 1: Informations de base -->
                    <div class="form-step active" data-step="1">
                        <div class="step-card">
                            <div class="step-header">
                                <h3><i class="fas fa-info-circle"></i> Informations de Base</h3>
                                <p>Sélectionnez la filière, le niveau et le jour</p>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="filiere">
                                        <i class="fas fa-graduation-cap"></i> Filière *
                                    </label>
                                    <select name="filiere" id="filiere" required>
                                        <option value="">-- Sélectionner une filière --</option>
                                        <?php foreach ($filieres as $f): ?>
                                            <option value="<?= $f['id'] ?>" <?= $filiereSelected == $f['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($f['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="niveau">
                                        <i class="fas fa-layer-group"></i> Niveau *
                                    </label>
                                    <select name="niveau" id="niveau" required>
                                        <option value="">-- Sélectionner un niveau --</option>
                                        <?php foreach ($niveaux as $n): ?>
                                            <option value="<?= $n['id'] ?>" <?= $niveauSelected == $n['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($n['code']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="jour">
                                        <i class="fas fa-calendar-day"></i> Jour *
                                    </label>
                                    <select name="jour" id="jour" required>
                                        <option value="">-- Sélectionner un jour --</option>
                                        <?php foreach ($jours_semaine as $j): ?>
                                            <option value="<?= $j ?>" <?= strtolower($jourSelected) === $j ? 'selected' : '' ?>>
                                                <?= ucfirst($j) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="semestre">
                                        <i class="fas fa-calendar-alt"></i> Semestre
                                    </label>
                                    <select name="semestre" id="semestre">
                                        <option value="">-- Optionnel --</option>
                                        <?php foreach ($semestres as $s): ?>
                                            <option value="<?= $s['id'] ?>" <?= $semestreSelected == $s['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($s['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="info-box">
                                <i class="fas fa-lightbulb"></i>
                                <div>
                                    <strong>Astuce :</strong> Vérifiez qu'aucun emploi n'existe déjà pour cette combinaison.
                                    Les conflits de professeurs seront détectés automatiquement.
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                                Suivant <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Créneaux horaires -->
                    <div class="form-step" data-step="2">
                        <div class="step-card">
                            <div class="step-header">
                                <h3><i class="fas fa-clock"></i> Créneaux Horaires</h3>
                                <p>Sélectionnez les matières pour chaque créneau</p>
                            </div>

                            <div class="creneaux-container">
                                <?php foreach ($creneaux_horaires as $num => $creneau): ?>
                                    <div class="creneau-card">
                                        <div class="creneau-header">
                                            <div class="creneau-title">
                                                <i class="fas fa-clock"></i>
                                                <?= $creneau['label'] ?>
                                            </div>
                                            <div class="creneau-time"><?= $creneau['horaire'] ?></div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label for="creneau<?= $num ?>">Matière</label>
                                            <select name="creneau<?= $num ?>" id="creneau<?= $num ?>" class="matiere-select" data-creneau="<?= $num ?>">
                                                <option value="0">-- Créneau libre --</option>
                                                <?php foreach ($matieres as $m): ?>
                                                    <option value="<?= $m['id'] ?>" data-prof="<?= htmlspecialchars($mapMatiereProf[$m['id']] ?? 'Non assigné') ?>">
                                                        <?= htmlspecialchars($m['nom']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="prof-info" id="profInfo<?= $num ?>"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="warning-box" id="conflictWarning" style="display: none;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div id="conflictMessage"></div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                                <i class="fas fa-arrow-left"></i> Précédent
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                                Suivant <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Aperçu et validation -->
                    <div class="form-step" data-step="3">
                        <div class="step-card">
                            <div class="step-header">
                                <h3><i class="fas fa-eye"></i> Aperçu de l'Emploi du Temps</h3>
                                <p>Vérifiez les informations avant validation</p>
                            </div>

                            <div class="preview-container">
                                <div class="preview-header">
                                    <div class="preview-info">
                                        <div class="preview-item">
                                            <span class="preview-label">Filière :</span>
                                            <span class="preview-value" id="previewFiliere">-</span>
                                        </div>
                                        <div class="preview-item">
                                            <span class="preview-label">Niveau :</span>
                                            <span class="preview-value" id="previewNiveau">-</span>
                                        </div>
                                        <div class="preview-item">
                                            <span class="preview-label">Jour :</span>
                                            <span class="preview-value" id="previewJour">-</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="preview-schedule">
                                    <?php foreach ($creneaux_horaires as $num => $creneau): ?>
                                        <div class="preview-slot">
                                            <div class="slot-time">
                                                <i class="fas fa-clock"></i>
                                                <?= $creneau['horaire'] ?>
                                            </div>
                                            <div class="slot-content" id="previewCreneau<?= $num ?>">
                                                <div class="empty-slot-preview">
                                                    <i class="fas fa-minus-circle"></i> Créneau libre
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                                <i class="fas fa-arrow-left"></i> Précédent
                            </button>
                            <button type="submit" name="action" value="create" class="btn btn-success">
                                <i class="fas fa-check"></i> Créer l'Emploi
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Help Panel -->
            <div class="help-panel">
                <div class="help-header">
                    <i class="fas fa-question-circle"></i>
                    <h4>Aide</h4>
                </div>
                
                <div class="help-content">
                    <div class="help-item">
                        <h5><i class="fas fa-info-circle"></i> Étapes</h5>
                        <ul>
                            <li><strong>Étape 1 :</strong> Sélectionnez filière, niveau et jour</li>
                            <li><strong>Étape 2 :</strong> Choisissez les matières pour chaque créneau</li>
                            <li><strong>Étape 3 :</strong> Vérifiez et validez</li>
                        </ul>
                    </div>
                    
                    <div class="help-item">
                        <h5><i class="fas fa-exclamation-triangle"></i> Conflits</h5>
                        <p>Le système détecte automatiquement si un professeur est déjà occupé au même créneau.</p>
                    </div>
                    
                    <div class="help-item">
                        <h5><i class="fas fa-lightbulb"></i> Astuces</h5>
                        <ul>
                            <li>Utilisez "Créneau libre" pour les pauses</li>
                            <li>Vérifiez l'aperçu avant de valider</li>
                            <li>Les champs marqués * sont obligatoires</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="ajouter_emploi.js"></script>
</body>
</html>
