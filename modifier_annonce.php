<?php
session_start();
require 'config.php';


if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id'])) {
    header('Location: gerer_annonces.php');
    exit;
}

$id = (int)$_GET['id'];

// Récupérer l'annonce
$stmt = $pdo->prepare("SELECT * FROM annonces WHERE id = :id");
$stmt->execute(['id' => $id]);
$annonce = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$annonce) {
    echo "Annonce introuvable.";
    exit;
}

// Mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if ($titre && $contenu) {
        $stmt = $pdo->prepare("UPDATE annonces SET titre = :titre, contenu = :contenu WHERE id = :id");
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'id' => $id
        ]);
        header("Location: gerer_annonces.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier l'annonce</title>
    <style>body {
  font-family: 'Montserrat', sans-serif;
  background: linear-gradient(to bottom right, #f0f4f8, #ffffff);
  color: #212529;
  padding: 40px 20px;
  animation: fadeIn 0.6s ease-in-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

h2 {
  text-align: center;
  color: #0a1440;
  margin-bottom: 30px;
  font-size: 2rem;
}

form {
  max-width: 600px;
  margin: auto;
  background: white;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 10px;
  color: #0a1440;
}

input[type="text"],
textarea {
  width: 100%;
  padding: 12px;
  border: 2px solid #ccc;
  border-radius: 10px;
  margin-bottom: 20px;
  font-size: 1rem;
  transition: border-color 0.3s ease;
}

input[type="text"]:focus,
textarea:focus {
  border-color: #0a1440;
  outline: none;
}

textarea {
  resize: vertical;
  min-height: 140px;
  font-family: 'Montserrat', sans-serif;
}

button[type="submit"] {
  width: 100%;
  padding: 14px;
  background: #0a1440;
  color: white;
  border: none;
  border-radius: 12px;
  font-weight: bold;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s ease;
}

button[type="submit"]:hover {
  background-color: #2539a8;
  transform: scale(1.03);
}

/* Responsive */
@media (max-width: 768px) {
  form {
    padding: 20px;
  }

  h2 {
    font-size: 1.6rem;
  }

  button[type="submit"] {
    font-size: 0.95rem;
  }
}
</style>
</head>
<body>
    <h2>Modifier l'annonce</h2>

    <form method="post">
        <label for="titre">Titre :</label>
        <input type="text" name="titre" id="titre" value="<?= htmlspecialchars($annonce['titre']) ?>" required>

        <label for="contenu">Contenu :</label>
        <textarea name="contenu" id="contenu" rows="5" required><?= htmlspecialchars($annonce['contenu']) ?></textarea>

        <button type="submit">Mettre à jour</button>
    </form>
</body>
</html>
