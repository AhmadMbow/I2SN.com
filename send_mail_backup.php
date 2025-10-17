<?php
// Configuration
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Vérifier la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée. Utilisez POST.']);
    exit;
}

// Récupération et nettoyage des données
$name    = isset($_POST['name']) ? trim(strip_tags($_POST['name'])) : '';
$email   = isset($_POST['email']) ? trim(strip_tags($_POST['email'])) : '';
$phone   = isset($_POST['phone']) ? trim(strip_tags($_POST['phone'])) : '';
$subject = isset($_POST['subject']) ? trim(strip_tags($_POST['subject'])) : '';
$message = isset($_POST['message']) ? trim(strip_tags($_POST['message'])) : '';

// Validation des champs obligatoires
$errors = [];

if (empty($name)) {
    $errors[] = 'Le nom est requis';
}

if (empty($email)) {
    $errors[] = 'L\'email est requis';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'L\'adresse email n\'est pas valide';
}

if (empty($subject)) {
    $errors[] = 'Le sujet est requis';
}

if (empty($message)) {
    $errors[] = 'Le message est requis';
}

// Si des erreurs existent
if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['error' => implode('. ', $errors)]);
    exit;
}

// Email de destination
$to = 'papaahmadmbow@gmail.com';

// TOUJOURS sauvegarder le message dans un fichier
$log_file = __DIR__ . '/contact_messages.log';
$log_entry = date('Y-m-d H:i:s') . " | $name | $email | " . ($phone ?: 'N/A') . " | $subject | $message\n";
file_put_contents($log_file, $log_entry, FILE_APPEND);

// Sauvegarder aussi dans un fichier détaillé (backup)
$backup_file = __DIR__ . '/messages_backup/' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^a-z0-9]/i', '_', $name) . '.txt';
$backup_dir = dirname($backup_file);

if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0755, true);
}

$backup_content = "═══════════════════════════════════════════════════════\n";
$backup_content .= "NOUVEAU MESSAGE DE CONTACT - I2SN\n";
$backup_content .= "═══════════════════════════════════════════════════════\n\n";
$backup_content .= "Date/Heure : " . date('d/m/Y à H:i:s') . "\n\n";
$backup_content .= "┌─────────────────────────────────────────────────────┐\n";
$backup_content .= "│ INFORMATIONS DE L'EXPÉDITEUR                       │\n";
$backup_content .= "└─────────────────────────────────────────────────────┘\n";
$backup_content .= "Nom complet  : $name\n";
$backup_content .= "Email        : $email\n";
$backup_content .= "Téléphone    : " . ($phone ?: 'Non fourni') . "\n\n";
$backup_content .= "┌─────────────────────────────────────────────────────┐\n";
$backup_content .= "│ MESSAGE                                             │\n";
$backup_content .= "└─────────────────────────────────────────────────────┘\n";
$backup_content .= "Sujet : $subject\n\n";
$backup_content .= "Message :\n";
$backup_content .= "─────────────────────────────────────────────────────\n";
$backup_content .= wordwrap($message, 70) . "\n";
$backup_content .= "─────────────────────────────────────────────────────\n\n";
$backup_content .= "═══════════════════════════════════════════════════════\n";
$backup_content .= "Ce message a été sauvegardé localement.\n";
$backup_content .= "Consultez le dossier: messages_backup/\n";
$backup_content .= "═══════════════════════════════════════════════════════\n";

file_put_contents($backup_file, $backup_content);

// Créer aussi un fichier HTML pour voir le message dans le navigateur
$html_file = __DIR__ . '/messages_backup/' . date('Y-m-d_H-i-s') . '_' . preg_replace('/[^a-z0-9]/i', '_', $name) . '.html';
$html_content = "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Message de $name</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .header .date {
            opacity: 0.9;
            font-size: 14px;
        }
        .content {
            padding: 40px;
        }
        .section {
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 18px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #43e97b;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        .label {
            font-weight: bold;
            color: #666;
        }
        .value {
            color: #333;
        }
        .value a {
            color: #667eea;
            text-decoration: none;
        }
        .value a:hover {
            text-decoration: underline;
        }
        .message-box {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid #43e97b;
            line-height: 1.8;
            color: #333;
            white-space: pre-wrap;
        }
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            font-size: 14px;
            color: #666;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.4);
        }
        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        .btn-secondary:hover {
            background: #667eea;
            color: white;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>📧 Nouveau Message de Contact</h1>
            <div class='date'>" . date('d/m/Y à H:i:s') . "</div>
        </div>
        <div class='content'>
            <div class='section'>
                <div class='section-title'>👤 Informations de l'expéditeur</div>
                <div class='info-grid'>
                    <div class='label'>Nom complet :</div>
                    <div class='value'>" . htmlspecialchars($name) . "</div>
                    
                    <div class='label'>Email :</div>
                    <div class='value'><a href='mailto:" . htmlspecialchars($email) . "'>" . htmlspecialchars($email) . "</a></div>
                    
                    <div class='label'>Téléphone :</div>
                    <div class='value'>" . ($phone ? htmlspecialchars($phone) : 'Non fourni') . "</div>
                </div>
            </div>
            
            <div class='section'>
                <div class='section-title'>📌 Sujet</div>
                <div style='font-size: 18px; font-weight: 600; color: #333;'>" . htmlspecialchars($subject) . "</div>
            </div>
            
            <div class='section'>
                <div class='section-title'>💬 Message</div>
                <div class='message-box'>" . nl2br(htmlspecialchars($message)) . "</div>
            </div>
            
            <div class='action-buttons'>
                <a href='mailto:" . htmlspecialchars($email) . "?subject=Re: " . urlencode($subject) . "' class='btn btn-primary'>
                    ✉️ Répondre par Email
                </a>
                " . ($phone ? "<a href='tel:" . htmlspecialchars($phone) . "' class='btn btn-secondary'>📞 Appeler</a>" : "") . "
            </div>
        </div>
        <div class='footer'>
            <p>© 2025 Institut Des Sciences SOULEYMANE NIANG (I2SN)</p>
            <p style='margin-top: 10px; font-size: 12px;'>
                Message sauvegardé localement • 
                <a href='../view_messages.php' style='color: #667eea;'>Voir tous les messages</a>
            </p>
        </div>
    </div>
</body>
</html>";

file_put_contents($html_file, $html_content);

// Log pour debug
error_log("Message sauvegardé: $backup_file et $html_file");

// Succès - Le message est sauvegardé
http_response_code(200);
echo json_encode([
    'success' => 'Message reçu avec succès! Nous vous répondrons dans les plus brefs délais.',
    'info' => [
        'message' => 'Votre message a été bien enregistré',
        'reference' => date('YmdHis'),
        'to' => $to,
        'saved' => true,
        'files' => [
            'log' => basename($log_file),
            'backup' => basename($backup_file),
            'html' => basename($html_file)
        ]
    ],
    'debug' => [
        'to' => $to,
        'subject' => "[I2SN Contact] $subject",
        'from' => $email,
        'saved_to' => 'messages_backup/',
        'view_url' => 'messages_backup/' . basename($html_file)
    ]
]);
?>
