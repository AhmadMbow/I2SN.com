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

// Configuration de l'email
$to = 'papaahmadmbow@gmail.com';
$email_subject = "[I2SN Contact] $subject";

// Construction du message HTML
$email_body = "
<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 0 auto; background-color: #f8f9fa; }
        .header { 
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); 
            color: white; 
            padding: 30px; 
            text-align: center; 
        }
        .header h2 { margin: 0; font-size: 24px; }
        .content { background: white; padding: 30px; }
        .info-row { 
            margin: 15px 0; 
            padding: 12px; 
            background: #f8f9fa; 
            border-radius: 5px; 
            border-left: 4px solid #43e97b;
        }
        .label { font-weight: bold; color: #43e97b; display: inline-block; min-width: 100px; }
        .message-box { 
            background: #f8f9fa; 
            padding: 20px; 
            border-left: 4px solid #43e97b; 
            margin-top: 20px; 
            border-radius: 5px;
        }
        .footer { 
            background: #2d3748; 
            color: white; 
            padding: 20px; 
            text-align: center; 
            font-size: 14px; 
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>📧 Nouveau Message - Site I2SN</h2>
        </div>
        <div class='content'>
            <div class='info-row'>
                <span class='label'>👤 Nom :</span> " . htmlspecialchars($name) . "
            </div>
            <div class='info-row'>
                <span class='label'>📧 Email :</span> <a href='mailto:" . htmlspecialchars($email) . "'>" . htmlspecialchars($email) . "</a>
            </div>";

if (!empty($phone)) {
    $email_body .= "
            <div class='info-row'>
                <span class='label'>📱 Téléphone :</span> " . htmlspecialchars($phone) . "
            </div>";
}

$email_body .= "
            <div class='info-row'>
                <span class='label'>📌 Sujet :</span> " . htmlspecialchars($subject) . "
            </div>
            <div class='message-box'>
                <p><span class='label'>💬 Message :</span></p>
                <p>" . nl2br(htmlspecialchars($message)) . "</p>
            </div>
        </div>
        <div class='footer'>
            <p>© 2025 Institut Des Sciences SOULEYMANE NIANG (I2SN)</p>
            <p>Ce message a été envoyé depuis le formulaire de contact du site web</p>
        </div>
    </div>
</body>
</html>
";

// Version texte brut (fallback)
$email_body_text = "Nouveau message de contact I2SN\n\n";
$email_body_text .= "Nom: $name\n";
$email_body_text .= "Email: $email\n";
if (!empty($phone)) {
    $email_body_text .= "Téléphone: $phone\n";
}
$email_body_text .= "Sujet: $subject\n\n";
$email_body_text .= "Message:\n$message\n\n";
$email_body_text .= "---\n";
$email_body_text .= "Ce message a été envoyé depuis le site I2SN";

// En-têtes de l'email
$headers = [];
$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/html; charset=UTF-8";
$headers[] = "From: Site I2SN <noreply@i2sn.edu.sn>";
$headers[] = "Reply-To: $name <$email>";
$headers[] = "X-Mailer: PHP/" . phpversion();
$headers[] = "X-Priority: 1";
$headers[] = "Importance: High";

// Tentative d'envoi de l'email
$mail_sent = @mail($to, $email_subject, $email_body, implode("\r\n", $headers));

if ($mail_sent) {
    // Log pour debug
    error_log("Email envoyé avec succès à $to depuis $email");
    
    http_response_code(200);
    echo json_encode([
        'success' => 'Message envoyé avec succès! Nous vous répondrons dans les plus brefs délais.',
        'debug' => [
            'to' => $to,
            'subject' => $email_subject,
            'from' => $email
        ]
    ]);
} else {
    // Log d'erreur
    error_log("Échec d'envoi d'email à $to depuis $email");
    
    // En cas d'échec, sauvegarder dans un fichier
    $log_file = __DIR__ . '/contact_messages.log';
    $log_entry = date('Y-m-d H:i:s') . " | $name | $email | $phone | $subject | $message\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
    
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur lors de l\'envoi du message. Votre message a été sauvegardé et nous vous contacterons rapidement.',
        'debug' => [
            'saved_to_log' => true,
            'log_file' => 'contact_messages.log'
        ]
    ]);
}
?>
