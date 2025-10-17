<?php
session_start();
require 'config.php';

// Accès réservé à la secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);

    if (!empty($titre) && !empty($contenu)) {
        $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu) VALUES (:titre, :contenu)");
        $stmt->execute([
            'titre' => $titre,
            'contenu' => $contenu
        ]);
        $message = "Annonce publiée avec succès.";
    } else {
        $message = "Veuillez remplir tous les champs.";
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une annonce</title>
    <style>
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(to right, #e0f7fa, #ffffff);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 40px;
            margin: 0;
        }

        .container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 30px 40px;
            width: 100%;
            max-width: 600px;
        }

        h2 {
            text-align: center;
            color: #0077cc;
            margin-bottom: 25px;
        }

        label {
            font-weight: 600;
            margin-top: 10px;
            display: block;
            color: #333;
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 15px;
            background-color: #f9f9f9;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #0077cc;
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 16px;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #005fa3;
        }

        .message {
            color: green;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }

        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #0077cc;
            text-decoration: none;
            font-weight: bold;
        }

        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Publier une nouvelle annonce</h2>

        <?php if (!empty($message)): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <form action="ajouter_annonce.php" method="post">
            <label for="titre">Titre de l'annonce :</label>
            <input type="text" name="titre" id="titre" required>

            <label for="contenu">Contenu :</label>
            <textarea name="contenu" id="contenu" rows="6" required></textarea>

            <button type="submit">Publier l’annonce</button>
        </form>

        <div class="back-link">
            <a href="secretary_dashboard.php">⬅ Retour au tableau de bord</a>
        </div>
    </div>
</body>
</html>
