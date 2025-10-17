<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit;
}

// Récupération et nettoyage des données du formulaire
$name    = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING) ?? '';
$email   = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL) ?? '';
$phone   = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING) ?? '';
$subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING) ?? '';
$message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING) ?? '';

// Vérification des champs
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    http_response_code(400);
    echo json_encode(['error' => 'Tous les champs obligatoires doivent être remplis']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Adresse email invalide']);
    exit;
}

// Envoi de l'e-mail via PHPMailer
$mail = new PHPMailer(true);

try {
    // Configuration du serveur SMTP sécurisé
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'ahmadoulebeau@gmail.com';
    $mail->Password   = 'vlgplbjwedxhzwaq'; // mot de passe d'application Gmail
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;
    $mail->CharSet    = 'UTF-8';

    // Configuration de l'email
    $mail->setFrom('noreply@i2sn.com', 'Site I2SN');
    $mail->addAddress('papaahmadmbow@gmail.com', 'Papa Ahmad Mbow');
    $mail->addReplyTo($email, $name);

    $mail->Subject = "[I2SN Contact] $subject";
    
    // Corps du message avec mise en forme HTML
    $mail->isHTML(true);
    $mail->Body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa; }
            .header { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: white; padding: 30px; border-radius: 0 0 10px 10px; }
            .info-row { margin: 15px 0; padding: 10px; background: #f8f9fa; border-radius: 5px; }
            .label { font-weight: bold; color: #43e97b; }
            .message-box { background: #f8f9fa; padding: 20px; border-left: 4px solid #43e97b; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>📧 Nouveau Message depuis le Site I2SN</h2>
            </div>
            <div class='content'>
                <div class='info-row'>
                    <span class='label'>👤 Nom :</span> $name
                </div>
                <div class='info-row'>
                    <span class='label'>📧 Email :</span> <a href='mailto:$email'>$email</a>
                </div>
                " . (!empty($phone) ? "<div class='info-row'><span class='label'>📱 Téléphone :</span> $phone</div>" : "") . "
                <div class='info-row'>
                    <span class='label'>📌 Sujet :</span> $subject
                </div>
                <div class='message-box'>
                    <p><span class='label'>💬 Message :</span></p>
                    <p>" . nl2br(htmlspecialchars($message)) . "</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Version texte brut pour les clients email ne supportant pas HTML
    $mail->AltBody = "Nouveau message de contact I2SN\n\n"
                   . "Nom: $name\n"
                   . "Email: $email\n"
                   . (!empty($phone) ? "Téléphone: $phone\n" : "")
                   . "Sujet: $subject\n\n"
                   . "Message:\n$message";

    $mail->send();

    http_response_code(200);
    echo json_encode(['success' => 'Message envoyé avec succès!']);
} catch (Exception $e) {
    error_log('Erreur PHPMailer: ' . $mail->ErrorInfo);
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de l\'envoi du message. Veuillez réessayer plus tard.']);
}
