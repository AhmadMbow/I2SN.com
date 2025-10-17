<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Récupère la filière et le niveau de l’étudiant connecté
$stmt = $pdo->prepare("SELECT filiere_id, niveau_id FROM etudiants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$etudiant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etudiant) {
    die("Profil étudiant introuvable.");
}

$filiere = $etudiant['filiere_id'];
$niveau = $etudiant['niveau_id'];

// Marquer tous les messages affichés comme lus (non expirés uniquement)
$update = $pdo->prepare("
    UPDATE messages 
    SET lu = TRUE 
    WHERE receiver_filiere_id = ? 
      AND receiver_niveau_id = ? 
      AND lu = FALSE 
      AND (expiration_date IS NULL OR expiration_date > NOW())
");
$update->execute([$filiere, $niveau]);

// Récupère les messages reçus non expirés
$sql = "
    SELECT m.id, u.nom AS sender_nom, m.titre, m.contenu, m.date_envoi, m.expiration_date, m.fichier_pdf
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.receiver_filiere_id = :filiere 
      AND m.receiver_niveau_id = :niveau
      AND (m.expiration_date IS NULL OR m.expiration_date > NOW())
    ORDER BY m.date_envoi DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([':filiere' => $filiere, ':niveau' => $niveau]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <title>Boîte de réception - Messages reçus</title>
  <style>
    /* RESET & BASE */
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
      padding: 40px 20px 80px;
      min-height: 100vh;
    }

    @keyframes fadeInBody {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    .container {
      width: 90%;
      max-width: 1200px;
      margin: auto;
    }

    a.back {
      display: inline-block;
      margin-bottom: 30px;
      font-weight: 700;
      color: white;
      background-color: #0a1440;
      padding: 10px 20px;
      border-radius: 12px;
      text-decoration: none;
      user-select: none;
      transition: background-color 0.3s ease;
      box-shadow: 0 4px 12px rgba(10, 20, 64, 0.4);
    }

    a.back:hover {
      background-color: #1976d2;
      text-decoration: none;
    }

    h1 {
      font-size: 2.6rem;
      font-weight: 700;
      color: #0a1440;
      text-align: center;
      margin-bottom: 40px;
      animation: slideInLeft 1s ease forwards;
    }

    ul {
      list-style: none;
      max-width: 900px;
      margin: 0 auto;
      padding-left: 0;
    }

    li {
      background: #fff;
      border-radius: 20px;
      padding: 24px 30px;
      margin-bottom: 24px;
      box-shadow: 0 8px 24px rgba(10, 20, 64, 0.1);
      transition: background-color 0.3s ease, transform 0.3s ease;
    }

    li:hover {
      background-color: #e0f2ff;
      transform: translateY(-4px);
    }

    li strong {
      display: block;
      font-size: 1.4rem;
      color: #0a1440;
      margin-bottom: 10px;
    }

    li em {
      display: block;
      font-style: normal;
      font-weight: 600;
      color: #555;
      font-size: 0.95rem;
      margin-bottom: 10px;
    }

    li p {
      font-size: 1rem;
      line-height: 1.5;
      color: #212529;
      white-space: pre-line;
    }

    li .expiration {
      font-size: 0.85rem;
      color: #dc3545;
      margin-top: 10px;
      font-weight: 600;
    }

    a.attachment-link {
      display: inline-block;
      margin-top: 15px;
      font-weight: 700;
      color: #1976d2;
      text-decoration: none;
      user-select: none;
      transition: color 0.3s ease;
    }

    a.attachment-link:hover {
      color: #004a8f;
      text-decoration: underline;
    }

    p.no-messages {
      text-align: center;
      font-size: 1.1rem;
      color: #555;
      max-width: 900px;
      margin: 0 auto;
    }

    @keyframes slideInLeft {
      from { transform: translateX(-40px); opacity: 0; }
      to { transform: translateX(0); opacity: 1; }
    }

    @media (max-width: 768px) {
      body {
        padding: 30px 15px 60px;
      }

      h1 {
        font-size: 2rem;
        margin-bottom: 30px;
      }

      li {
        padding: 18px 20px;
        margin-bottom: 18px;
      }

      li strong {
        font-size: 1.2rem;
      }

      li em {
        font-size: 0.85rem;
        margin-bottom: 12px;
      }

      li p {
        font-size: 0.95rem;
      }
    }
  </style>
</head>
<body>

  <a href="student_dashboard.php" class="back">← Retour au tableau de bord</a>
  <h1>📩 Messages reçus</h1>

  <?php if (empty($messages)) : ?>
    <p class="no-messages">Aucun message reçu.</p>
  <?php else : ?>
    <ul>
      <?php foreach ($messages as $msg) : ?>
        <li>
          <strong><?= htmlspecialchars($msg['titre']) ?></strong>
          <em>Envoyé par Mr <?= htmlspecialchars($msg['sender_nom']) ?> le <?= date('d/m/Y H:i', strtotime($msg['date_envoi'])) ?></em>
          <p><?= nl2br(htmlspecialchars($msg['contenu'])) ?></p>

          <?php if (!empty($msg['expiration_date'])): ?>
            <div class="expiration">Expire le <?= date('d/m/Y H:i', strtotime($msg['expiration_date'])) ?></div>
          <?php endif; ?>

          <?php if (!empty($msg['fichier_pdf'])): ?>
            <a href="uploads/<?= htmlspecialchars($msg['fichier_pdf']) ?>" class="attachment-link" target="_blank">📎 Télécharger la pièce jointe (PDF)</a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

</body>
</html>
