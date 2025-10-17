<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$professeur_id = $_SESSION['user_id'];
$message = '';

// Suppression d'un message
if (isset($_GET['supprimer'])) {
    $msg_id = intval($_GET['supprimer']);
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = :id AND sender_id = :prof_id");
    $stmt->execute(['id' => $msg_id, 'prof_id' => $professeur_id]);
    $message = "Message supprimé avec succès.";
}

// Récupération des messages non expirés
$stmt = $pdo->prepare("
    SELECT m.id, m.titre, m.contenu, m.date_envoi, m.expiration_date,
           f.nom AS filiere, n.code AS niveau, m.fichier_pdf
    FROM messages m
    JOIN filieres f ON m.receiver_filiere_id = f.id
    JOIN niveaux n ON m.receiver_niveau_id = n.id
    WHERE m.sender_id = :prof_id
      AND (m.expiration_date IS NULL OR m.expiration_date > NOW())
    ORDER BY m.date_envoi DESC
");

$stmt->execute(['prof_id' => $professeur_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Messages envoyés</title>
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
      padding: 30px 20px;
      color: #212529;
      animation: fadeIn 0.8s ease-in-out;
      max-width: 900px;
      margin: auto;
    }

    @keyframes fadeIn {
      from { opacity: 0; }
      to { opacity: 1; }
    }

    h2 {
      text-align: center;
      color: #0a1440;
      font-size: 2.4rem;
      margin-bottom: 30px;
      font-weight: 700;
      letter-spacing: 1px;
      animation: slideInTop 0.9s ease;
    }

    .message {
      background: #ffffff;
      border-left: 6px solid #0a1440;
      margin: 20px auto;
      padding: 20px 25px;
      max-width: 750px;
      border-radius: 16px;
      box-shadow: 0 8px 24px rgba(10, 20, 64, 0.1);
      position: relative;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .message:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 28px rgba(10, 20, 64, 0.15);
    }

    .message h3 {
      color: #0a1440;
      font-size: 1.3rem;
      margin-bottom: 12px;
      font-weight: 700;
    }

    .message p {
      color: #333;
      font-size: 1.05rem;
      line-height: 1.5;
    }

    .message small {
      display: block;
      margin-top: 12px;
      color: #666;
      font-size: 0.9rem;
    }

    .delete-btn {
      background-color: #dc3545;
      color: white;
      padding: 8px 16px;
      font-weight: 600;
      font-size: 0.95rem;
      border: none;
      border-radius: 35px;
      text-decoration: none;
      transition: all 0.3s ease;
      box-shadow: 0 6px 16px rgba(220, 53, 69, 0.3);
      position: absolute;
      right: 20px;
      top: 20px;
    }

    .delete-btn:hover {
      background-color: #a52733;
      transform: scale(1.05);
    }

    a.return-link {
      display: block;
      text-align: center;
      margin-top: 40px;
      color: #ffc107;
      background: #0a1440;
      padding: 12px 24px;
      border-radius: 30px;
      font-weight: 700;
      text-decoration: none;
      box-shadow: 0 8px 20px rgba(10, 20, 64, 0.2);
      transition: background-color 0.3s ease, transform 0.3s ease;
    }

    a.return-link:hover {
      background-color: #1d2c74;
      transform: scale(1.05);
    }

    @keyframes slideInTop {
      from {
        transform: translateY(-30px);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    @media (max-width: 768px) {
      body {
        padding: 20px 15px;
      }

      .message {
        padding: 18px;
      }

      h2 {
        font-size: 2rem;
      }

      .delete-btn {
        font-size: 0.85rem;
        padding: 6px 14px;
      }
    }
    </style>
</head>
<body>

<h2>📨 Messages envoyés</h2>

<?php if ($message): ?>
    <div style="color: green; text-align: center; font-weight: bold;"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (count($messages) > 0): ?>
    <?php foreach ($messages as $msg): ?>
        <div class="message">
            <h3>
                <?= htmlspecialchars($msg['titre']) ?>
                <a class="delete-btn" href="?supprimer=<?= $msg['id'] ?>" onclick="return confirm('Supprimer ce message ?')">🗑 Supprimer</a>
            </h3>
            <p><?= nl2br(htmlspecialchars($msg['contenu'])) ?></p>
            <small>
                Envoyé le <?= date('d/m/Y à H:i', strtotime($msg['date_envoi'])) ?> | <?= $msg['filiere'] ?> - <?= $msg['niveau'] ?>
            </small>
            <?php if (!empty($msg['expiration_date'])): ?>
                <small style="color: #dc3545;">Expire le <?= date('d/m/Y à H:i', strtotime($msg['expiration_date'])) ?></small>
            <?php endif; ?>
            <?php if (!empty($msg['fichier_pdf'])): ?>
                <small><a href="uploads/<?= urlencode($msg['fichier_pdf']) ?>" target="_blank" style="color: #1976d2;">📎 Voir le fichier joint</a></small>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p style="text-align: center;">Aucun message actif à afficher.</p>
<?php endif; ?>

<a href="teacher_dashboard.php" class="return-link">← Retour au tableau de bord</a>

</body>
</html>
