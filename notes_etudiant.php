<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'config.php';


// Vérifier si l’étudiant est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// **Récupérer l’ID de l’étudiant connecté**
$etudiant_id = $_SESSION['user_id'];

// Récupérer les notes de l’étudiant connecté
$stmt = $pdo->prepare("
    SELECT m.nom AS matiere, n.note, s.nom AS semestre, n.date_saisie
    FROM notes n
    JOIN matieres m ON n.matiere_id = m.id
    JOIN semestres s ON n.semestre_id = s.id
    WHERE n.etudiant_id = :id
    ORDER BY n.date_saisie DESC
");


$stmt->execute(['id' => $etudiant_id]);

$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Mes notes</title>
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
  animation: fadeInBody 0.8s ease-in-out;
  padding: 40px 20px;
}

@keyframes fadeInBody {
  from { opacity: 0; }
  to { opacity: 1; }
}

h2 {
  color: #0a1440;
  font-size: 2.8rem;
  font-weight: 700;
  margin-bottom: 2rem;
  text-align: center;
  animation: slideInLeft 1s ease forwards;
}

/* TABLEAU NOTES */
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
}

thead th {
  padding: 16px 12px;
  user-select: none;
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
}

/* MESSAGE SI PAS DE NOTE */
p {
  text-align: center;
  font-size: 1.2rem;
  color: #444;
  margin-top: 3rem;
}

/* BOUTON RETOUR TABLEAU DE BORD */
.retour-dashboard {
  margin-top: 40px;
  text-align: center;
}

.btn-retour {
  display: inline-block;
  background-color: #0a1440;
  color: white;
  font-weight: 700;
  padding: 12px 28px;
  border-radius: 25px;
  text-decoration: none;
  box-shadow: 0 6px 20px rgba(10, 20, 64, 0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  user-select: none;
}

.btn-retour:hover {
  background-color: #1976d2;
  transform: scale(1.05);
  text-decoration: none;
}

/* LIEN DECONNEXION */
a[href="logout.php"] {
  display: block;
  margin: 40px auto 0;
  width: max-content;
  color: #dc3545;
  font-weight: 700;
  text-decoration: none;
  padding: 10px 20px;
  border-radius: 20px;
  box-shadow: 0 6px 20px rgba(220, 53, 69, 0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  user-select: none;
}

a[href="logout.php"]:hover {
  background-color: #a52733;
  color: white;
  transform: scale(1.05);
}

/* RESPONSIVE */
@media (max-width: 768px) {
  body {
    padding: 20px 15px;
  }

  h2 {
    font-size: 2.2rem;
  }

  table {
    font-size: 0.9rem;
  }

  .btn-retour {
    width: 100%;
    padding: 14px 0;
    font-size: 1.1rem;
  }

  a[href="logout.php"] {
    width: 100%;
    text-align: center;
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

<h2>Mes notes</h2>

<?php if (empty($notes)): ?>
    <p>Aucune note enregistrée pour le moment.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Matière</th>
                <th>Note</th>
                <th>Semestre</th>
                <th>Date de saisie</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($notes as $note): ?>
                <tr>
                    <td><?= htmlspecialchars($note['matiere']) ?></td>
                    <td><?= htmlspecialchars($note['note']) ?></td>
                    <td><?= htmlspecialchars($note['semestre']) ?></td>
                    <td><?= date('d/m/Y', strtotime($note['date_saisie'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<div class="retour-dashboard">
    <a href="student_dashboard.php" class="btn-retour">⬅ Retour au tableau de bord</a>
</div>




</body>
</html>
