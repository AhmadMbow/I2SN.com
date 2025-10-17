<?php
session_start();
require 'config.php';

// Vérifie que seul le secrétaire peut accéder
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}


try {
    $etudiants = $pdo->query("SELECT id, nom, prenom FROM users WHERE role = 'student' ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur lors de la récupération des étudiants : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Générer un bulletin</title>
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
  padding: 40px 20px;
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  animation: fadeInBody 0.8s ease-in-out;
}

@keyframes fadeInBody {
  from { opacity: 0; }
  to { opacity: 1; }
}

.container {
  max-width: 480px;
  width: 100%;
  background: white;
  border-radius: 20px;
  padding: 32px 28px;
  box-shadow: 0 12px 32px rgba(10, 20, 64, 0.12);
  text-align: center;
}

h2 {
  color: #0a1440;
  margin-bottom: 24px;
  font-weight: 700;
  font-size: 1.9rem;
  animation: slideInLeft 1s ease forwards;
}

form {
  display: flex;
  flex-direction: column;
  gap: 20px;
  text-align: left;
}

label {
  font-weight: 600;
  color: #0a1440;
  margin-bottom: 6px;
  display: block;
}

select {
  padding: 10px 14px;
  font-size: 1rem;
  border: 1.5px solid #ccc;
  border-radius: 12px;
  transition: border-color 0.3s ease;
  cursor: pointer;
  width: 100%;
}

select:focus, select:hover {
  border-color: #1976d2;
  outline: none;
}

button[type="submit"] {
  background-color: #0a1440;
  color: #ffc107;
  font-weight: 700;
  padding: 14px 0;
  font-size: 1.1rem;
  border: none;
  border-radius: 30px;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(10, 20, 64, 0.5);
  transition: background-color 0.3s ease, transform 0.3s ease;
  user-select: none;
}

button[type="submit"]:hover {
  background-color: #1976d2;
  transform: scale(1.05);
}

a {
  display: inline-block;
  margin-top: 28px;
  color: #0a1440;
  font-weight: 700;
  text-decoration: none;
  transition: color 0.3s ease;
  user-select: none;
}

a:hover {
  color: #1976d2;
  text-decoration: underline;
}

/* Responsive */
@media (max-width: 480px) {
  .container {
    padding: 24px 18px;
  }
}

@keyframes slideInLeft {
  from { transform: translateX(-40px); opacity: 0; }
  to { transform: translateX(0); opacity: 1; }
}
</style>
</head>
<body>

<div class="container">
    <h2>📄 Générer un bulletin étudiant</h2>

   <form action="generer_bulletin_pdf.php" method="post">
    <label for="etudiant">Sélectionner un étudiant :</label>
    <select name="etudiant_id" id="etudiant" required>
        <option value="">-- Choisir un étudiant --</option>
        <?php foreach ($etudiants as $etudiant): ?>
            <option value="<?= $etudiant['id'] ?>">
                <?= htmlspecialchars($etudiant['nom']) ?> <?= htmlspecialchars($etudiant['prenom']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <!-- ✅ Liste déroulante pour choisir le semestre -->
    <label for="semestre">Semestre :</label>
    <select name="semestre" id="semestre" required>
        <option value="les_deux">Les deux semestres</option>
        <option value="premier">Premier semestre</option>
        <option value="second">Second semestre</option>
    </select>

    <button type="submit">Générer le bulletin PDF</button>
</form>

    <a href="gerer_notes.php">⬅ Retour à la gestion des notes</a>
</div>

</body>
</html>
