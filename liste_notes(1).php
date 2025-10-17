<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';

// ✅ Vérification de session et définition du professeur
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$professeur_id = $_SESSION['user_id'];

// === Gestion du filtre avec session pour persistance ===
// Si on reçoit un filtre en GET, on met à jour la session
if (isset($_GET['filiere_id'])) {
    $_SESSION['filiere_id'] = intval($_GET['filiere_id']);
}
if (isset($_GET['niveau_id'])) {
    $_SESSION['niveau_id'] = intval($_GET['niveau_id']);
}
// On récupère ensuite les filtres en session ou 0 par défaut
$filiere_id = $_SESSION['filiere_id'] ?? 0;
$niveau_id = $_SESSION['niveau_id'] ?? 0;

// ✅ Suppression d'une note
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    $stmt = $pdo->prepare("
        SELECT n.id FROM notes n
        JOIN prof_matieres pm ON n.matiere_id = pm.matiere_id
        WHERE n.id = :id AND pm.professeur_id = :prof_id
    ");
    $stmt->execute(['id' => $id, 'prof_id' => $professeur_id]);

    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM notes WHERE id = :id")->execute(['id' => $id]);
        header("Location: liste_notes.php?msg=Note supprimée");
        exit;
    }
}

// ✅ Récupérer filières et niveaux pour le formulaire
$filieres = $pdo->query("SELECT id, nom FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$niveaux = $pdo->query("SELECT id, code FROM niveaux ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

// ✅ Récupération des notes du professeur avec filtres appliqués
$sql = "
    SELECT notes.id, users.nom, users.prenom, matieres.nom AS matiere, notes.note, semestres.nom AS semestre, notes.date_saisie
    FROM notes 
    JOIN users ON notes.etudiant_id = users.id 
    JOIN etudiants e ON e.user_id = users.id
    JOIN matieres ON notes.matiere_id = matieres.id 
    JOIN semestres ON notes.semestre_id = semestres.id
    JOIN prof_matieres ON notes.matiere_id = prof_matieres.matiere_id 
    WHERE prof_matieres.professeur_id = :prof_id
";

$params = ['prof_id' => $professeur_id];

if ($filiere_id > 0) {
    $sql .= " AND e.filiere_id = :filiere_id";
    $params['filiere_id'] = $filiere_id;
}

if ($niveau_id > 0) {
    $sql .= " AND e.niveau_id = :niveau_id";
    $params['niveau_id'] = $niveau_id;
}

$sql .= " ORDER BY users.nom, semestres.id";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des notes - Professeur</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
 <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

:root {
  --primary: #0a1440;
  --accent: #ffc107;
  --soft-accent: #ffe066;
  --bg-light: #f9fafc;
  --white: #ffffff;
  --red: #e53935;
  --red-dark: #b71c1c;
  --blue-light: #e3f2fd;
  --text: #0d47a1;
  --shadow: rgba(0, 0, 0, 0.05);
}

* {
  box-sizing: border-box;
}

body {
  font-family: 'Inter', sans-serif;
  background: linear-gradient(135deg, var(--bg-light), #ffffff);
  margin: 0;
  padding: 40px 20px;
  color: var(--primary);
  min-height: 100vh;
}

h2 {
  text-align: center;
  font-weight: 800;
  font-size: 2.5rem;
  margin-bottom: 30px;
  background: linear-gradient(90deg, var(--primary), #42a5f5);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.button {
  display: inline-block;
  padding: 12px 20px;
  background: linear-gradient(90deg, var(--accent), #42a5f5);
  color: var(--primary);
  font-weight: 600;
  font-size: 0.95rem;
  border: none;
  border-radius: 14px;
  box-shadow: 0 5px 15px rgba(66,165,245,0.3);
  text-decoration: none;
  transition: all 0.3s ease;
  margin: 3px;
}

.button:hover {
  background: linear-gradient(90deg, #42a5f5, var(--accent));
  transform: scale(1.05);
}

.button-danger {
  background: var(--red);
  color: white;
}

.button-danger:hover {
  background: var(--red-dark);
  transform: scale(1.05);
}

table {
  width: 100%;
  max-width: 1000px;
  margin: 0 auto;
  border-collapse: separate;
  border-spacing: 0 10px;
  background: var(--white);
  border-radius: 18px;
  box-shadow: 0 10px 25px var(--shadow);
  overflow: hidden;
}

thead tr {
  background: linear-gradient(90deg, var(--primary), #42a5f5);
  color: white;
  font-weight: 700;
}

thead th, tbody td {
  padding: 14px 20px;
  text-align: left;
}

tbody tr {
  background: #fefefe;
  transition: background 0.3s ease;
}

tbody tr:hover {
  background: var(--blue-light);
}

.message {
  background: #d0f0c0;
  padding: 12px 20px;
  border: 1px solid #66bb6a;
  color: #2e7d32;
  border-radius: 10px;
  text-align: center;
  font-weight: 600;
  max-width: 600px;
  margin: 20px auto;
}

@media (max-width: 768px) {
  h2 {
    font-size: 1.8rem;
  }

  .button {
    padding: 10px 16px;
    font-size: 0.85rem;
  }

  table {
    font-size: 0.85rem;
  }

  thead th, tbody td {
    padding: 10px 12px;
  }
}
.button-edit {
  background: linear-gradient(90deg, #4caf50, #81c784); /* Vert clair à foncé */
  color: white;
  font-weight: 600;
  border: none;
  border-radius: 12px;
  padding: 10px 20px;
  box-shadow: 0 6px 12px rgba(76, 175, 80, 0.25);
  transition: all 0.3s ease;
  display: inline-block;
  text-decoration: none;
}

.button-edit:hover {
  background: linear-gradient(90deg, #388e3c, #66bb6a); /* Vert plus foncé */
  transform: translateY(-2px) scale(1.05);
  color: #fff;
}
.button-back {
  background: linear-gradient(90deg, #ffd600, #42a5f5); /* Jaune → Bleu */
  color: #0d47a1;
  font-weight: 600;
  padding: 10px 22px;
  border-radius: 50px;
  box-shadow: 0 6px 14px rgba(25, 118, 210, 0.2);
  transition: all 0.3s ease;
  text-decoration: none;
  display: inline-block;
}

.button-back:hover {
  background: linear-gradient(90deg, #42a5f5, #ffd600); /* Inversé au hover */
  color: #002171;
  transform: scale(1.05);
}
#modalOverlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(10, 20, 64, 0.5);
  display: none;
  justify-content: center;
  align-items: center;
  z-index: 9999;
}

.modalBox {
  background: white;
  padding: 30px;
  border-radius: 16px;
  width: 90%;
  max-width: 400px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
  text-align: center;
  animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
  from { transform: scale(0.9); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.modalBox p {
  font-size: 1.1rem;
  margin-bottom: 20px;
  color: #0a1440;
}

.modalButtons {
  display: flex;
  justify-content: space-around;
}

.modalButtons .btn {
  padding: 10px 20px;
  font-weight: bold;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  text-decoration: none;
  font-family: 'Inter', sans-serif;
}

.modalButtons .cancel {
  background-color: #6c757d;
  color: white;
}

.modalButtons .cancel:hover {
  background-color: #5a6268;
}

.modalButtons .confirm {
  background-color: #e53935;
  color: white;
}

.modalButtons .confirm:hover {
  background-color: #b71c1c;
}

   </style>
<?php if (isset($_GET['msg'])): ?>
    <div class="message"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<a href="teacher_dashboard.php?filiere_id=<?= $filiere_id ?>&niveau_id=<?= $niveau_id ?>" class="button button-back">⬅ Retour à mon espace</a>

<h2>📄 Liste des notes saisies</h2>

<!-- Formulaire de filtre -->
<form method="get" style="text-align:center; margin-bottom:20px;">
    <label for="filiere">Filière :</label>
    <select name="filiere_id" id="filiere" onchange="this.form.submit()">
        <option value="0">-- Toutes --</option>
        <?php foreach ($filieres as $f): ?>
            <option value="<?= $f['id'] ?>" <?= ($filiere_id == $f['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($f['nom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="niveau">Niveau :</label>
    <select name="niveau_id" id="niveau" onchange="this.form.submit()">
        <option value="0">-- Tous --</option>
        <?php foreach ($niveaux as $n): ?>
            <option value="<?= $n['id'] ?>" <?= ($niveau_id == $n['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($n['code']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<table>
    <thead>
        <tr>
            <th>Étudiant</th>
            <th>Matière</th>
            <th>Note</th>
            <th>Semestre</th>
            <th>Date saisie</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php if (empty($notes)): ?>
        <tr><td colspan="6" style="text-align:center;">Aucune note trouvée.</td></tr>
    <?php else: ?>
        <?php foreach ($notes as $note): ?>
            <tr>
                <td><?= htmlspecialchars($note['nom'] . ' ' . $note['prenom']) ?></td>
                <td><?= htmlspecialchars($note['matiere']) ?></td>
                <td><?= htmlspecialchars($note['note']) ?></td>
                <td><?= htmlspecialchars($note['semestre']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($note['date_saisie'])) ?></td>
                <td>
                   <a href="teacher_dashboard.php?modifier=<?= $note['id'] ?>&filiere_id=<?= $filiere_id ?>&niveau_id=<?= $niveau_id ?>" class="button button-edit">✏ Modifier</a>
                   <a href="liste_notes.php?supprimer=<?= $note['id'] ?>" class="button button-danger" onclick="return confirmCustomDelete(this.href);">🗑 Supprimer</a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<!-- MODAL de confirmation personnalisée -->
<div id="modalOverlay" style="display: none;">
  <div class="modalBox">
    <p id="modalMessage">Voulez-vous vraiment supprimer cette note ?</p>
    <div class="modalButtons">
      <button class="btn cancel" onclick="closeModal()">Annuler</button>
      <a href="#" id="confirmDeleteBtn" class="btn confirm">Supprimer</a>
    </div>
  </div>
</div>

<script>
  let deleteLink = '';

  function confirmCustomDelete(url) {
    deleteLink = url;
    document.getElementById('confirmDeleteBtn').href = deleteLink;
    document.getElementById('modalOverlay').style.display = 'flex';
    return false;
  }

  function closeModal() {
    document.getElementById('modalOverlay').style.display = 'none';
    deleteLink = '';
  }
</script>

</body>
</html>
