<?php
require 'config.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$filiereFilter = $_GET['filiere'] ?? '';
$niveauFilter = isset($_GET['niveau']) && is_numeric($_GET['niveau']) ? (int)$_GET['niveau'] : '';

// Charger matières
$matieres = $pdo->query("SELECT id, nom FROM matieres")->fetchAll(PDO::FETCH_ASSOC);
$matieres_assoc = [];
foreach ($matieres as $m) {
    $matieres_assoc[$m['id']] = $m['nom'];
}

// Charger filières
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$filieres_assoc = [];
foreach ($filieres as $f) {
    $filieres_assoc[$f['id']] = $f['nom'];
}

// Charger niveaux avec code
$niveauOptions = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// Suppression
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM emplois WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash_message'] = "Emploi supprimé avec succès.";
    header("Location: gerer_emplois.php?filiere=" . urlencode($filiereFilter) . "&niveau=" . urlencode($niveauFilter));
    exit;
}

// Récupérer options pour les filtres : filiere_id distincts dans emplois
$filiereOptionsIds = $pdo->query("SELECT DISTINCT filiere_id FROM emplois ORDER BY filiere_id")->fetchAll(PDO::FETCH_COLUMN);

// Requête principale avec jointures et filtres
$sql = "
    SELECT emplois.*, filieres.nom AS filiere_nom, n.code AS niveau_code
    FROM emplois
    LEFT JOIN filieres ON emplois.filiere_id = filieres.id
    LEFT JOIN niveaux n ON emplois.niveau_id = n.id
";

$conditions = [];
$params = [];

if ($filiereFilter !== '') {
    $conditions[] = "emplois.filiere_id = ?";
    $params[] = $filiereFilter;
}
if ($niveauFilter !== '') {
    $conditions[] = "emplois.niveau_id = ?";
    $params[] = $niveauFilter;
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= "
    ORDER BY filiere_nom, niveau_code,
    CASE jour
        WHEN 'Lundi' THEN 1
        WHEN 'Mardi' THEN 2
        WHEN 'Mercredi' THEN 3
        WHEN 'Jeudi' THEN 4
        WHEN 'Vendredi' THEN 5
        WHEN 'Samedi' THEN 6
        WHEN 'Dimanche' THEN 7
        ELSE 8
    END
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$emplois = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
?>
<style>/* RESET & BASE */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Montserrat', sans-serif;
  background: linear-gradient(to bottom right, #f0f4f8, #ffffff);
  color: #212529;
  line-height: 1.6;
  scroll-behavior: smooth;
  padding: 40px 20px;
  animation: fadeInBody 0.8s ease-in-out;
}

@keyframes fadeInBody {
  from { opacity: 0; }
  to { opacity: 1; }
}

.container {
  max-width: 1200px;
  margin: auto;
}

/* TITRE */
h2 {
  color: #0a1440;
  font-size: 2.8rem;
  font-weight: 700;
  margin-bottom: 2rem;
  text-align: center;
  animation: slideInLeft 1s ease forwards;
}

/* LIEN RETOUR */
.back-link {
  display: inline-block;
  background-color: #0a1440;
  color: white;
  padding: 12px 28px;
  border-radius: 25px;
  text-decoration: none;
  font-weight: 700;
  box-shadow: 0 6px 20px rgba(10, 20, 64, 0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  margin-bottom: 20px;
  user-select: none;
}

.back-link:hover {
  background-color: #1976d2;
  transform: scale(1.05);
  text-decoration: none;
}

/* ZONE ACTIONS HAUT */
.actions-top {
  display: flex;
  justify-content: space-between;
  flex-wrap: wrap;
  align-items: center;
  gap: 15px;
  margin-bottom: 25px;
}

/* BOUTON AJOUTER */
.add-button {
  background-color: #ffc107;
  color: #0a1440;
  font-weight: 700;
  padding: 12px 32px;
  border-radius: 35px;
  text-decoration: none;
  box-shadow: 0 6px 16px rgba(255,193,7,0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  user-select: none;
}

.add-button:hover {
  background-color: #ffdb4d;
  transform: scale(1.05);
}

/* FORMULAIRE FILTRES */
form {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

form label {
  font-weight: 600;
  color: #0a1440;
}

form select {
  padding: 8px 12px;
  border-radius: 8px;
  border: 1.5px solid #ccc;
  font-size: 1rem;
  transition: border-color 0.3s ease;
  cursor: pointer;
}

form select:hover, form select:focus {
  border-color: #1976d2;
  outline: none;
}

/* TABLEAU */
table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0 12px;
  background-color: #f9fafc;
  border-radius: 16px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(10, 20, 64, 0.08);
  font-size: 1rem;
}

thead tr {
  background-color: #0a1440;
  color: #ffc107;
  text-align: center;
  font-weight: 700;
  user-select: none;
}

thead th {
  padding: 16px 12px;
}

tbody tr {
  background: white;
  transition: background-color 0.3s ease;
  cursor: default;
}

tbody tr:hover {
  background-color: #e0f2ff;
}

tbody td {
  padding: 14px 12px;
  text-align: center;
  color: #212529;
  vertical-align: middle;
}

/* MESSAGE TABLEAU VIDE */
.empty-msg {
  text-align: center;
  font-style: italic;
  color: #666;
  padding: 20px 0;
}

/* ACTIONS (icônes) */
.action-icons {
  display: flex;
  justify-content: center;
  gap: 10px;
}

.action-icons a {
  background-color: #0a1440;
  border-radius: 8px;
  padding: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.3s ease, transform 0.3s ease;
  cursor: pointer;
  user-select: none;
}

.action-icons a svg {
  fill: white;
  width: 18px;
  height: 18px;
}

.action-icons a:hover {
  background-color: #1976d2;
  transform: scale(1.1);
}

/* RESPONSIVE */
@media (max-width: 768px) {
  .actions-top {
    flex-direction: column;
    gap: 12px;
  }

  form {
    justify-content: center;
  }

  h2 {
    font-size: 2.2rem;
  }

  table {
    font-size: 0.9rem;
  }

  .back-link, .add-button {
    width: 100%;
    text-align: center;
    padding: 14px 0;
    border-radius: 30px;
  }
}

/* ANIMATIONS */
@keyframes slideInLeft {
  from { transform: translateX(-40px); opacity: 0; }
  to { transform: translateX(0); opacity: 1; }
}
.table-responsive {
  width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  border-radius: 16px;
}

.table-responsive table {
  min-width: 800px; /* ou plus selon tes colonnes */
}

</style>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des emplois du temps</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <style>
        /* ... (le CSS que tu as fourni) ... */
    </style>
</head>
<body>
<div class="container">
    <a href="secretary_dashboard.php" class="back-link">⬅ Retour au tableau de bord</a>
    <h2>📘 Gestion des emplois du temps</h2>

    <div class="actions-top" style="justify-content: space-between; flex-wrap: wrap;">
        <a href="ajouter_emploi.php?filiere=<?= urlencode($filiereFilter) ?>&niveau=<?= urlencode($niveauFilter) ?>" class="add-button">➕ Ajouter un emploi</a>

        <form method="GET" style="display: inline-flex; align-items: center; gap: 12px; margin-top: 10px;">
            <label for="filiereFilter" style="font-weight: 600;">Filtrer par filière :</label>
            <select id="filiereFilter" name="filiere" onchange="this.form.submit()" style="padding: 8px; border-radius: 6px; border: 1.5px solid #ccc;">
                <option value="">-- Toutes les filières --</option>
                <?php foreach ($filiereOptionsIds as $filiereId): 
                    $nom = $filieres_assoc[$filiereId] ?? 'Inconnu';
                ?>
                    <option value="<?= htmlspecialchars($filiereId) ?>" <?= ($filiereId == $filiereFilter) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($nom) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="niveauFilter" style="font-weight: 600;">Filtrer par niveau :</label>
            <select id="niveauFilter" name="niveau" onchange="this.form.submit()" style="padding: 8px; border-radius: 6px; border: 1.5px solid #ccc;">
                <option value="">-- Tous les niveaux --</option>
                <?php foreach ($niveauOptions as $option): ?>
                    <option value="<?= htmlspecialchars($option['id']) ?>" <?= ($option['id'] == $niveauFilter) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($option['code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Filière</th>
                    <th>Niveau</th>
                    <th>Jour</th>
                    <th>8h - 10h</th>
                    <th>10h - 12h</th>
                    <th>14h - 16h</th>
                    <th>16h - 18h</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($emplois) === 0): ?>
                    <tr><td colspan="8" class="empty-msg">Aucun emploi du temps trouvé.</td></tr>
                <?php else: ?>
                    <?php foreach ($emplois as $emploi): ?>
                        <tr>
                            <td><?= htmlspecialchars($emploi['filiere_nom'] ?? 'Inconnu') ?></td>
                            <td><?= htmlspecialchars($emploi['niveau_code'] ?? $emploi['niveau_id']) ?></td>
                            <td><?= htmlspecialchars($emploi['jour']) ?></td>
                            <td><?= ((int)$emploi['creneau1'] === 0) ? '—' : ($matieres_assoc[(int)$emploi['creneau1']] ?? '—') ?></td>
                            <td><?= ((int)$emploi['creneau2'] === 0) ? '—' : ($matieres_assoc[(int)$emploi['creneau2']] ?? '—') ?></td>
                            <td><?= ((int)$emploi['creneau3'] === 0) ? '—' : ($matieres_assoc[(int)$emploi['creneau3']] ?? '—') ?></td>
                            <td><?= ((int)$emploi['creneau4'] === 0) ? '—' : ($matieres_assoc[(int)$emploi['creneau4']] ?? '—') ?></td>
                            <td class="action-icons">
                                <a href="modifier_emploi.php?id=<?= $emploi['id'] ?>&filiere=<?= urlencode($filiereFilter) ?>&niveau=<?= urlencode($niveauFilter) ?>" title="Modifier">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="18" viewBox="0 0 24 24" fill="white" width="18">
                                        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 
                                        7.04a1.003 1.003 0 0 0 0-1.42l-2.34-2.34a1.003 
                                        1.003 0 0 0-1.42 0l-1.83 1.83 
                                        3.75 3.75 1.84-1.82z"/>
                                    </svg>
                                </a>

                                <a href="?delete=<?= $emploi['id'] ?>&filiere=<?= urlencode($filiereFilter) ?>&niveau=<?= urlencode($niveauFilter) ?>" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer cet emploi ?');">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="18" viewBox="0 0 24 24" fill="white" width="18">
                                        <path d="M0 0h24v24H0z" fill="none"/>
                                        <path d="M16 9v10H8V9h8m-1.5-6h-5l-1 1H5v2h14V4h-4.5l-1-1z"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
