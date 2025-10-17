<?php
session_start();
require 'config.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['filiere_id']) || empty($_POST['niveau_id']) || empty($_POST['titre']) || empty($_POST['contenu'])) {
        $errors[] = "Tous les champs sont obligatoires.";
    }

    $filiere_id = $_POST['filiere_id'] ?? null;
    $niveau_id = $_POST['niveau_id'] ?? null;
    $titre = trim($_POST['titre'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    $duree = $_POST['duree'] ?? 'aucune';  // <-- récupère la durée
    $fichier_pdf = null;

    // Calculer la date d'expiration selon la durée
    $expiration_date = null;
    if ($duree !== 'aucune') {
        $now = new DateTime();
        switch ($duree) {
            case '1j':
                $now->modify('+1 day');
                break;
            case '3j':
                $now->modify('+3 days');
                break;
            case '7j':
                $now->modify('+7 days');
                break;
            case '30j':
                $now->modify('+30 days');
                break;
        }
        $expiration_date = $now->format('Y-m-d H:i:s');
    }

    if (empty($errors)) {
        // Gestion du PDF
        if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['pdf']['tmp_name'];
            $fileName = $_FILES['pdf']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileExtension !== 'pdf') {
                $errors[] = "Seuls les fichiers PDF sont autorisés.";
            } else {
                $uploadFileDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadFileDir)) {
                    if (!mkdir($uploadFileDir, 0755, true)) {
                        $errors[] = "Impossible de créer le dossier d'upload.";
                    }
                }
                if (empty($errors)) {
                    $newFileName = uniqid('msg_') . '.pdf';
                    $dest_path = $uploadFileDir . $newFileName;
                    if (!move_uploaded_file($fileTmpPath, $dest_path)) {
                        $errors[] = "Erreur lors de l'enregistrement du fichier.";
                    } else {
                        $fichier_pdf = $newFileName;
                    }
                }
            }
        }

        if (empty($errors)) {
            try {
                // Nouvelle requête avec expiration_date
                $stmt = $pdo->prepare("INSERT INTO messages (
                    sender_id, receiver_filiere_id, receiver_niveau_id, titre, contenu, fichier_pdf, date_envoi, expiration_date
                ) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");

                $stmt->execute([
                    $_SESSION['user_id'],
                    $filiere_id,
                    $niveau_id,
                    $titre,
                    $contenu,
                    $fichier_pdf,
                    $expiration_date
                ]);

                header("Location: teacher_dashboard.php?message=Message envoyé avec succès !");
                exit;
            } catch (PDOException $e) {
                $errors[] = "Erreur SQL : " . $e->getMessage();
            }
        }
    }
}

// Affichage des erreurs
if (!empty($errors)) {
    foreach ($errors as $err) {
        echo "<p style='color: red;'>$err</p>";
    }
}
?>
