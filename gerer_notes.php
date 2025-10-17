<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';

// Restreindre l'accès à la secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

// Gestion suppression note
if (isset($_GET['supprimer'])) {
    $id_sup = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_sup]);
    header('Location: gerer_notes.php');
    exit;
}

// Récupérer la liste des étudiants (id, nom, prénom)
$etudiants = $pdo->query("SELECT id, nom, prenom FROM users WHERE role = 'student' ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Variable pour messages
$message = '';
// Charger la liste des matières pour la liste déroulante
$matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire d'ajout/modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $etudiant_id = $_POST['etudiant_id'];
    $matiere_id = isset($_POST['matiere_id']) ? (int)$_POST['matiere_id'] : 0;
    $note = floatval($_POST['note']);
    $semestre = trim($_POST['semestre']);
    $note_id = isset($_POST['note_id']) ? intval($_POST['note_id']) : 0;

    if ($note_id > 0) {
        // Modification
        $stmt = $pdo->prepare("UPDATE notes SET etudiant_id = :etudiant_id, matiere = :matiere, note = :note, semestre = :semestre WHERE id = :id");
        $stmt->execute([
            'etudiant_id' => $etudiant_id,
            'matiere' => $matiere,
            'note' => $note,
            'semestre' => $semestre,
            'id' => $note_id
        ]);
        $matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

        $message = "Note modifiée avec succès.";
    } else {
        // Ajout
        
    $stmt = $pdo->prepare("INSERT INTO notes (etudiant_id, matiere_id, note, semestre) VALUES (:etudiant_id, :matiere_id, :note, :semestre)");
    $stmt->execute([
        'etudiant_id' => $etudiant_id,
        'matiere_id' => $matiere_id,
        'note' => $note,
        'semestre' => $semestre
    ]);

    $matieres = $pdo->query("SELECT id, nom FROM matieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);


        $message = "Note ajoutée avec succès.";
    }
}

// Edition : récupération des données d'une note si id est en GET
$note_a_modifier = null;
if (isset($_GET['modifier'])) {
    $id_mod = (int)$_GET['modifier'];
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_mod]);
    $note_a_modifier = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Liste des notes, avec infos étudiants
$filtre_etudiant = isset($_GET['filtre_etudiant']) ? (int)$_GET['filtre_etudiant'] : 0;

if ($filtre_etudiant > 0) {
   $stmt = $pdo->prepare("
    SELECT notes.id, users.nom, users.prenom, matieres.nom AS matiere, notes.note, semestres.nom AS semestre, notes.date_saisie
    FROM notes
    JOIN users ON notes.etudiant_id = users.id
    JOIN matieres ON notes.matiere_id = matieres.id
    JOIN semestres ON notes.semestre_id = semestres.id
    WHERE users.id = :etudiant_id
    ORDER BY users.nom, semestres.id, matieres.nom
");
    // Filtrer par étudiant
    $stmt->execute(['etudiant_id' => $filtre_etudiant]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
   $notes = $pdo->query("
    SELECT notes.id, users.nom, users.prenom, matieres.nom AS matiere, notes.note, semestres.nom AS semestre, notes.date_saisie
    FROM notes
    JOIN users ON notes.etudiant_id = users.id
    JOIN matieres ON notes.matiere_id = matieres.id
    JOIN semestres ON notes.semestre_id = semestres.id
    ORDER BY users.nom, semestres.id, matieres.nom
")->fetchAll(PDO::FETCH_ASSOC);

}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Gérer les notes des étudiants</title>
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

h3 {
  color: #0a1440;
  font-weight: 700;
  margin-bottom: 1rem;
  font-size: 2rem;
  animation: slideInLeft 1s ease forwards;
}

.container {
  max-width: 1100px;
  margin: auto;
}

/* FORMULAIRE FILTRE */
form {
  margin-bottom: 25px;
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

form label {
  font-weight: 600;
  color: #0a1440;
}

form select {
  padding: 8px 14px;
  border-radius: 8px;
  border: 1.5px solid #ccc;
  font-size: 1rem;
  cursor: pointer;
  transition: border-color 0.3s ease;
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
  font-weight: 700;
  user-select: none;
  text-align: center;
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
  vertical-align: middle;
  color: #212529;
}

/* Message tableau vide */
tbody td[colspan] {
  font-style: italic;
  color: #666;
}

/* Bouton génération PDF */
a[href="generer_bulletin.php"] {
  display: inline-block;
  padding: 12px 28px;
  background-color: #0a1440;
  color: #ffc107;
  font-weight: 700;
  border-radius: 25px;
  text-decoration: none;
  box-shadow: 0 6px 20px rgba(10, 20, 64, 0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  user-select: none;
}

a[href="generer_bulletin.php"]:hover {
  background-color: #1976d2;
  transform: scale(1.05);
}

/* Lien retour tableau de bord */
p > a {
  color: #0a1440;
  text-decoration: none;
  font-weight: 700;
  user-select: none;
  transition: color 0.3s ease;
}

p > a:hover {
  color: #1976d2;
  text-decoration: underline;
}

/* RESPONSIVE */
@media (max-width: 768px) {
  form {
    justify-content: center;
  }

  h3 {
    font-size: 1.7rem;
  }

  table {
    font-size: 0.9rem;
  }

  a[href="generer_bulletin.php"] {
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
</style>
</head>
<body>


<form method="get" action="gerer_notes.php" style="margin-bottom: 20px;">
    <label for="filtre_etudiant"><strong>Filtrer par étudiant :</strong></label>
    <select name="filtre_etudiant" id="filtre_etudiant" onchange="this.form.submit()">
        <option value="">-- Tous les étudiants --</option>
        <?php foreach ($etudiants as $etudiant): ?>
            <option value="<?= $etudiant['id'] ?>"
                <?= (isset($_GET['filtre_etudiant']) && $_GET['filtre_etudiant'] == $etudiant['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($etudiant['nom'] . ' ' . $etudiant['prenom']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<h3>Liste des notes</h3>
<table>
    <thead>
        <tr>
            <th>Étudiant</th>
            <th>Matière</th>
            <th>Note</th>
            <th>Semestre</th>
            <th>Date saisie</th>
           
        </tr>
    </thead>
    <tbody>
        <?php if (count($notes) === 0): ?>
            <tr><td colspan="6" style="text-align:center;">Aucune note enregistrée.</td></tr>
        <?php else: ?>
            <?php foreach ($notes as $note): ?>
                <tr>
                    <td><?= htmlspecialchars($note['nom'] . ' ' . $note['prenom']) ?></td>
                    <td><?= htmlspecialchars($note['matiere']) ?></td>
                    <td><?= htmlspecialchars($note['note']) ?></td>
                    <td><?= htmlspecialchars($note['semestre']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($note['date_saisie']))) ?></td>
                    
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
<div style="margin-top: 20px;">
    <h3>Génération de bulletin</h3>
    <p>
        <a href="generer_bulletin.php" style="padding: 10px 15px; background-color: #0077cc; color: white; border-radius: 6px; text-decoration: none;">
            📄 Générer un bulletin PDF
        </a>
    </p>
</div>

<p><a href="secretary_dashboard.php" style="color:#0077cc; text-decoration:none; font-weight:bold;">⬅ Retour au tableau de bord</a></p>

</body>
</html>
