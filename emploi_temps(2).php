<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$professeur_id = $_SESSION['user_id'];
$message = '';

// Infos professeur
$stmt = $pdo->prepare("SELECT prenom, nom FROM users WHERE id = :id");
$stmt->execute(['id' => $professeur_id]);
$professeur = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$professeur) die("Professeur introuvable.");

// Matières du professeur
$stmt = $pdo->prepare("
    SELECT m.id, m.nom 
    FROM matieres m 
    JOIN prof_matieres pm ON m.id = pm.matiere_id 
    WHERE pm.professeur_id = :professeur_id
");
$stmt->execute(['professeur_id' => $professeur_id]);
$matieres = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (!$matieres) die("Aucune matière trouvée.");

// Etudiants
$etudiants = $pdo->query("
    SELECT id, nom, prenom 
    FROM users 
    WHERE role = 'student' 
    ORDER BY nom
")->fetchAll(PDO::FETCH_ASSOC);

// Traitement ajout/modif note
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $note_id = intval($_POST['note_id'] ?? 0);
    $etudiant_id = intval($_POST['etudiant_id']);
    $matiere_id = intval($_POST['matiere_id']);
    $note = floatval($_POST['note']);
    $semestre = trim($_POST['semestre']);

    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM prof_matieres WHERE matiere_id = :matiere_id AND professeur_id = :prof_id");
    $stmtCheck->execute(['matiere_id' => $matiere_id, 'prof_id' => $professeur_id]);

    if ($stmtCheck->fetchColumn() == 0) {
        $message = "Vous ne pouvez pas gérer cette matière.";
    } else {
        if ($note_id > 0) {
            $stmt = $pdo->prepare("UPDATE notes SET etudiant_id = :etudiant_id, matiere_id = :matiere_id, note = :note, semestre = :semestre WHERE id = :id");
            $stmt->execute([
                'etudiant_id' => $etudiant_id,
                'matiere_id' => $matiere_id,
                'note' => $note,
                'semestre' => $semestre,
                'id' => $note_id
            ]);
            $message = "Note modifiée avec succès.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO notes (etudiant_id, matiere_id, note, semestre) VALUES (:etudiant_id, :matiere_id, :note, :semestre)");
            $stmt->execute([
                'etudiant_id' => $etudiant_id,
                'matiere_id' => $matiere_id,
                'note' => $note,
                'semestre' => $semestre
            ]);
            $message = "Note ajoutée avec succès.";
        }
    }
}

// Suppression
if (isset($_GET['supprimer'])) {
    $id_sup = intval($_GET['supprimer']);
    $stmt = $pdo->prepare("SELECT matiere_id FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_sup]);
    $matiere = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($matiere) {
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM prof_matieres WHERE matiere_id = :matiere_id AND professeur_id = :prof_id");
        $stmtCheck->execute(['matiere_id' => $matiere['matiere_id'], 'prof_id' => $professeur_id]);
        if ($stmtCheck->fetchColumn() > 0) {
            $stmt = $pdo->prepare("DELETE FROM notes WHERE id = :id");
            $stmt->execute(['id' => $id_sup]);
            $message = "Note supprimée.";
        }
    }
}

// Récupération de l'emploi du temps du professeur (avec noms des matières)
$emploi_sql = "
    SELECT e.jour, f.nom AS filiere, n.code AS niveau,
           m1.nom AS matiere1, m2.nom AS matiere2, m3.nom AS matiere3, m4.nom AS matiere4
    FROM emplois e
    LEFT JOIN filieres f ON e.filiere_id = f.id
    LEFT JOIN niveaux n ON e.niveau_id = n.id
    LEFT JOIN matieres m1 ON e.creneau1 = m1.id
    LEFT JOIN matieres m2 ON e.creneau2 = m2.id
    LEFT JOIN matieres m3 ON e.creneau3 = m3.id
    LEFT JOIN matieres m4 ON e.creneau4 = m4.id
    WHERE e.creneau1 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau2 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau3 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
       OR e.creneau4 IN (SELECT matiere_id FROM prof_matieres WHERE professeur_id = :prof_id)
    ORDER BY
        CASE e.jour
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




$stmt = $pdo->prepare($emploi_sql);
$stmt->execute(['prof_id' => $professeur_id]);

$emplois_prof = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Modifier note
$note_a_modifier = null;
if (isset($_GET['modifier'])) {
    $id_mod = intval($_GET['modifier']);
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = :id");
    $stmt->execute(['id' => $id_mod]);
    $note_a_modifier = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Liste des notes du prof
// Liste des notes du prof — remplacer l’ancien bloc
$stmt = $pdo->prepare("
    SELECT
        notes.id,
        users.nom,
        users.prenom,
        matieres.nom AS matiere,
        notes.note,
        sem.nom AS semestre,    -- on récupère le nom du semestre
        notes.date_saisie
    FROM notes
    JOIN users       ON notes.etudiant_id = users.id
    JOIN matieres    ON notes.matiere_id   = matieres.id
    JOIN semestres   AS sem ON notes.semestre_id = sem.id  -- on rejoint semestres
    JOIN prof_matieres
      ON notes.matiere_id = prof_matieres.matiere_id
    WHERE prof_matieres.professeur_id = :prof_id
    ORDER BY users.nom, sem.id
");
$stmt->execute(['prof_id' => $professeur_id]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Emploi du temps - <?= htmlspecialchars($professeur['prenom']) ?></title>
 <style>
   :root {
  --primary: #0a1440;
  --accent: #ffc107;
  --soft-accent: #ffdd57;
  --bg-light: #f9fafd;
  --white: #ffffff;
  --shadow: rgba(0, 0, 0, 0.06);
  --blue-light: #e3f2fd;
  --green: #28a745;
}

body {
  font-family: 'Montserrat', sans-serif;
  background: linear-gradient(to bottom right, var(--bg-light), #ffffff);
  margin: 0;
  padding: 30px 20px 60px;
  color: var(--primary);
  display: flex;
  flex-direction: column;
  align-items: center;
  animation: fadeInBody 1s ease;
  max-width: 1000px;
  margin-inline: auto;
}

@keyframes fadeInBody {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

h1 {
  font-size: 2.6rem;
  font-weight: 800;
  color: var(--primary);
  text-align: center;
  margin-bottom: 10px;
  text-shadow: 1px 1px 4px rgba(10, 20, 64, 0.1);
}

h3 {
  font-size: 1.3rem;
  font-weight: 600;
  margin-bottom: 30px;
  color: var(--primary);
  opacity: 0.9;
  text-align: center;
}

table {
  width: 100%;
  background: var(--white);
  border-collapse: collapse;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 12px 25px rgba(10, 20, 64, 0.1);
  margin-bottom: 30px;
  animation: fadeInBody 1.2s ease;
}

thead {
  background: linear-gradient(90deg, var(--primary), #2539a8);
}

th {
  color: white;
  padding: 16px;
  font-size: 1rem;
  text-align: center;
  font-weight: bold;
  letter-spacing: 0.5px;
}

td {
  padding: 14px;
  text-align: center;
  font-size: 0.95rem;
  border-bottom: 1px solid #edf2f7;
  transition: background 0.3s ease;
}

tbody tr:nth-child(even) {
  background-color: #f7fbff;
}

tbody tr:hover {
  background-color: #e3f2fd;
}

tr:last-child td {
  border-bottom: none;
}

/* Bouton retour */
.btn-back {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  padding: 12px 26px;
  background: var(--accent);
  color: var(--primary);
  text-decoration: none;
  font-weight: 700;
  font-size: 1rem;
  border-radius: 35px;
  box-shadow: 0 6px 18px rgba(255, 193, 7, 0.4);
  transition: background-color 0.3s ease, transform 0.3s ease;
}

.btn-back:hover {
  background-color: var(--soft-accent);
  transform: scale(1.05);
  color: var(--primary);
}

.btn-back svg {
  width: 20px;
  height: 20px;
  fill: currentColor;
}

/* Responsive */
@media (max-width: 768px) {
  h1 {
    font-size: 2rem;
  }

  h3 {
    font-size: 1.1rem;
  }

  th, td {
    padding: 10px;
    font-size: 0.85rem;
  }

  .btn-back {
    font-size: 0.95rem;
    padding: 10px 22px;
  }
}

</style>
</head>
<body>
    <h1>Emploi du temps de <?= htmlspecialchars($professeur['prenom'] . ' ' . $professeur['nom']) ?></h1>
    <h3>Votre emploi du temps</h3>

    <?php if (empty($emplois_prof)): ?>
        <p style="color:#888;">Aucun cours programmé pour vous.</p>
    <?php else: ?>
        <div id="emploiContainer">
        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <th>Jour</th>
                    <th>Filière</th>
                    <th>Niveau</th>
                    <th>8h-10h</th>
                    <th>10h-12h</th>
                    <th>14h-16h</th>
                    <th>16h-18h</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($emplois_prof as $emploi): ?>
                <?php
                    $colors = [
                        'Lundi' => '#e3f2fd',
                        'Mardi' => '#e8f5e9',
                        'Mercredi' => '#fff3e0',
                        'Jeudi' => '#fce4ec',
                        'Vendredi' => '#ede7f6',
                        'Samedi' => '#f3e5f5',
                        'Dimanche' => '#ffebee'
                    ];
                    $bg = $colors[$emploi['jour']] ?? '#ffffff';
                ?>
                <tr style="background-color: <?= $bg ?>;">
                    <td><strong><?= htmlspecialchars($emploi['jour'] ?? 'Jour') ?></strong></td>
                    <td><?= htmlspecialchars($emploi['filiere'] ?? 'Inconnue') ?></td>
                    <td><?= htmlspecialchars($emploi['niveau'] ?? '') ?></td>
                    <td><?= htmlspecialchars($emploi['matiere1'] ?? 'Heure libre') ?></td>
                    <td><?= htmlspecialchars($emploi['matiere2'] ?? 'Heure libre') ?></td>
                    <td><?= htmlspecialchars($emploi['matiere3'] ?? 'Heure libre') ?></td>
                    <td><?= htmlspecialchars($emploi['matiere4'] ?? 'Heure libre') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <!-- Bouton Export PDF -->
        <div style="text-align:center; margin: 20px 0;">
            <button onclick="printEmploi()" style="padding:10px 20px; background-color:#007bff; color:white; border:none; border-radius:5px; cursor:pointer;">
                📄 Imprimer / Exporter en PDF
            </button>
        </div>
    <?php endif; ?>

    <a href="teacher_dashboard.php" class="btn-back">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg>
        Retour à l'espace professeur
    </a>

    <!-- Impression ciblée -->
    <script>
    function printEmploi() {
        const printContents = document.getElementById('emploiContainer').innerHTML;
        const originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        location.reload(); // Recharge après impression
    }
    </script>
</body>
</html>
