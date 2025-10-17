<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirection selon le rôle (protection double au cas où)

if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'teacher':
            $redirect_page = 'teacher_dashboard.php';
            break;
        case 'student':
            $redirect_page = 'student_dashboard.php';
            break;
        case 'secretary':
            $redirect_page = 'secretary_dashboard.php';
            break;
        case 'admin':
            $redirect_page = 'admin_dashboard.php';
            break;
        default:
            $redirect_page = 'login.php'; // rôle inconnu
            break;
    }
} else {
    $redirect_page = 'login.php';
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ancien = $_POST['ancien_password'];
    $nouveau = $_POST['nouveau_password'];
    $confirmer = $_POST['confirmer_password'];

    if ($nouveau !== $confirmer) {
        $message = "❌ Les nouveaux mots de passe ne correspondent pas.";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($ancien, $user['password'])) {
            $message = "❌ Ancien mot de passe incorrect.";
        } else {
            $hash = password_hash($nouveau, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$hash, $_SESSION['user_id']]);
            $message = "✅ Mot de passe modifié avec succès.";

            // Après succès, on redirige vers la page selon rôle après 2 secondes
            header("refresh:2;url=$redirect_page");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Changer le mot de passe - I2SN School</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    --danger-gradient: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);
    --glass-bg: rgba(255, 255, 255, 0.95);
    --glass-border: rgba(255, 255, 255, 0.3);
    --shadow-sm: 0 2px 10px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 8px 30px rgba(0, 0, 0, 0.12);
    --shadow-lg: 0 15px 50px rgba(0, 0, 0, 0.15);
    --text-dark: #2d3748;
    --text-gray: #718096;
    --border-color: #e2e8f0;
    --success-color: #38ef7d;
    --warning-color: #f7b733;
    --danger-color: #fc4a1a;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
    position: relative;
    overflow: hidden;
}

/* Animated background particles */
body::before {
    content: '';
    position: absolute;
    width: 200%;
    height: 200%;
    background-image: 
        radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
        radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.15) 0%, transparent 50%),
        radial-gradient(circle at 40% 20%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
    animation: float 20s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -30px) rotate(120deg); }
    66% { transform: translate(-20px, 20px) rotate(240deg); }
}

.container {
    position: relative;
    z-index: 1;
    width: 100%;
    max-width: 500px;
    animation: slideIn 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.card {
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    border-radius: 30px;
    padding: 50px 40px;
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--glass-border);
    position: relative;
    overflow: hidden;
}

.card::before {
    content: '';
    position: absolute;
    top: -2px;
    left: -2px;
    right: -2px;
    height: 6px;
    background: var(--primary-gradient);
    border-radius: 30px 30px 0 0;
}

.card-header {
    text-align: center;
    margin-bottom: 40px;
}

.logo-container {
    width: 80px;
    height: 80px;
    margin: 0 auto 20px;
    background: var(--primary-gradient);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
    color: white;
    box-shadow: var(--shadow-md);
    animation: rotate3d 3s ease-in-out infinite;
}

@keyframes rotate3d {
    0%, 100% { transform: perspective(400px) rotateY(0deg); }
    50% { transform: perspective(400px) rotateY(15deg); }
}

.card-title {
    font-size: 28px;
    font-weight: 700;
    background: var(--primary-gradient);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 8px;
}

.card-subtitle {
    color: var(--text-gray);
    font-size: 14px;
    font-weight: 500;
}

.alert {
    padding: 16px 20px;
    border-radius: 15px;
    margin-bottom: 30px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideDown 0.5s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.alert-success {
    background: linear-gradient(135deg, rgba(56, 239, 125, 0.15) 0%, rgba(17, 153, 142, 0.15) 100%);
    border: 2px solid var(--success-color);
    color: #0f7d69;
}

.alert-error {
    background: linear-gradient(135deg, rgba(252, 74, 26, 0.15) 0%, rgba(247, 183, 51, 0.15) 100%);
    border: 2px solid var(--danger-color);
    color: #c53030;
}

.alert i {
    font-size: 20px;
}

.form-group {
    margin-bottom: 25px;
}

.form-label {
    display: block;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 10px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-label i {
    color: #667eea;
}

.input-wrapper {
    position: relative;
}

.form-input {
    width: 100%;
    padding: 16px 50px 16px 20px;
    border: 2px solid var(--border-color);
    border-radius: 15px;
    font-size: 15px;
    font-family: 'Poppins', sans-serif;
    transition: all 0.3s ease;
    background: white;
}

.form-input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    transform: translateY(-2px);
}

.form-input.valid {
    border-color: var(--success-color);
}

.form-input.invalid {
    border-color: var(--danger-color);
}

.toggle-password {
    position: absolute;
    right: 18px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--text-gray);
    cursor: pointer;
    font-size: 18px;
    padding: 5px;
    transition: all 0.3s ease;
}

.toggle-password:hover {
    color: #667eea;
    transform: translateY(-50%) scale(1.1);
}

/* Password strength indicator */
.password-strength {
    margin-top: 12px;
    display: none;
}

.password-strength.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.strength-bar {
    height: 6px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 8px;
}

.strength-progress {
    height: 100%;
    width: 0%;
    transition: all 0.4s ease;
    border-radius: 10px;
}

.strength-progress.weak {
    width: 33%;
    background: linear-gradient(90deg, #fc4a1a, #f7b733);
}

.strength-progress.medium {
    width: 66%;
    background: linear-gradient(90deg, #f7b733, #ffa500);
}

.strength-progress.strong {
    width: 100%;
    background: linear-gradient(90deg, #11998e, #38ef7d);
}

.strength-text {
    font-size: 12px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 6px;
}

.strength-text.weak { color: #fc4a1a; }
.strength-text.medium { color: #f7b733; }
.strength-text.strong { color: #11998e; }

/* Requirements checklist */
.requirements {
    background: #f7fafc;
    border-radius: 12px;
    padding: 15px;
    margin-top: 12px;
    display: none;
}

.requirements.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

.requirements-title {
    font-size: 12px;
    font-weight: 600;
    color: var(--text-gray);
    margin-bottom: 10px;
}

.requirement-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--text-gray);
    margin-bottom: 6px;
    transition: all 0.3s ease;
}

.requirement-item i {
    width: 16px;
    font-size: 14px;
}

.requirement-item.met {
    color: var(--success-color);
}

.requirement-item.met i {
    animation: checkPop 0.4s ease;
}

@keyframes checkPop {
    0% { transform: scale(0); }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); }
}

.btn {
    width: 100%;
    padding: 18px;
    border: none;
    border-radius: 15px;
    font-size: 16px;
    font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer;
    transition: all 0.4s ease;
    position: relative;
    overflow: hidden;
}

.btn-primary {
    background: var(--primary-gradient);
    color: white;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(102, 126, 234, 0.5);
}

.btn-primary:active {
    transform: translateY(-1px);
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
    transition: left 0.5s ease;
}

.btn-primary:hover::before {
    left: 100%;
}

.btn-secondary {
    background: white;
    color: #667eea;
    border: 2px solid #667eea;
    box-shadow: none;
    margin-top: 15px;
}

.btn-secondary:hover {
    background: #667eea;
    color: white;
    transform: translateY(-2px);
}

.divider {
    text-align: center;
    margin: 25px 0;
    position: relative;
}

.divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: var(--border-color);
}

.divider-text {
    position: relative;
    display: inline-block;
    padding: 0 15px;
    background: var(--glass-bg);
    color: var(--text-gray);
    font-size: 13px;
    font-weight: 500;
}

/* Loading animation */
.btn-loading {
    pointer-events: none;
    opacity: 0.7;
}

.btn-loading::after {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    top: 50%;
    left: 50%;
    margin-left: -10px;
    margin-top: -10px;
    border: 3px solid transparent;
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
    .card {
        padding: 40px 30px;
    }
    
    .card-title {
        font-size: 24px;
    }
    
    .logo-container {
        width: 70px;
        height: 70px;
        font-size: 35px;
    }
}

@media (max-width: 480px) {
    body {
        padding: 15px;
    }
    
    .card {
        padding: 30px 20px;
        border-radius: 25px;
    }
    
    .card-title {
        font-size: 22px;
    }
}
</style>
</head>

<body>
<div class="container">
    <div class="card">
        <div class="card-header">
            <div class="logo-container">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1 class="card-title">Changer le mot de passe</h1>
            <p class="card-subtitle">Sécurisez votre compte avec un nouveau mot de passe</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= strpos($message, '✅') !== false ? 'alert-success' : 'alert-error' ?>">
                <i class="fas <?= strpos($message, '✅') !== false ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="passwordForm" novalidate>
            <div class="form-group">
                <label class="form-label" for="ancien_password">
                    <i class="fas fa-lock"></i>
                    Ancien mot de passe
                </label>
                <div class="input-wrapper">
                    <input 
                        type="password" 
                        class="form-input" 
                        id="ancien_password" 
                        name="ancien_password" 
                        required 
                        autocomplete="current-password"
                    />
                    <button type="button" class="toggle-password" data-target="ancien_password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="nouveau_password">
                    <i class="fas fa-key"></i>
                    Nouveau mot de passe
                </label>
                <div class="input-wrapper">
                    <input 
                        type="password" 
                        class="form-input" 
                        id="nouveau_password" 
                        name="nouveau_password" 
                        required 
                        autocomplete="new-password"
                    />
                    <button type="button" class="toggle-password" data-target="nouveau_password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                
                <!-- Password strength indicator -->
                <div class="password-strength" id="strengthIndicator">
                    <div class="strength-bar">
                        <div class="strength-progress" id="strengthProgress"></div>
                    </div>
                    <div class="strength-text" id="strengthText">
                        <i class="fas fa-circle-info"></i>
                        <span>Entrez un mot de passe</span>
                    </div>
                </div>

                <!-- Requirements checklist -->
                <div class="requirements" id="requirements">
                    <div class="requirements-title">Exigences du mot de passe :</div>
                    <div class="requirement-item" id="req-length">
                        <i class="fas fa-circle"></i>
                        <span>Au moins 8 caractères</span>
                    </div>
                    <div class="requirement-item" id="req-uppercase">
                        <i class="fas fa-circle"></i>
                        <span>Une lettre majuscule</span>
                    </div>
                    <div class="requirement-item" id="req-lowercase">
                        <i class="fas fa-circle"></i>
                        <span>Une lettre minuscule</span>
                    </div>
                    <div class="requirement-item" id="req-number">
                        <i class="fas fa-circle"></i>
                        <span>Un chiffre</span>
                    </div>
                    <div class="requirement-item" id="req-special">
                        <i class="fas fa-circle"></i>
                        <span>Un caractère spécial (!@#$%^&*)</span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="confirmer_password">
                    <i class="fas fa-check-double"></i>
                    Confirmer le nouveau mot de passe
                </label>
                <div class="input-wrapper">
                    <input 
                        type="password" 
                        class="form-input" 
                        id="confirmer_password" 
                        name="confirmer_password" 
                        required 
                        autocomplete="new-password"
                    />
                    <button type="button" class="toggle-password" data-target="confirmer_password">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div id="matchIndicator" style="margin-top: 8px; font-size: 12px; font-weight: 600;"></div>
            </div>

            <button type="submit" class="btn btn-primary" id="submitBtn">
                <i class="fas fa-shield-check"></i> Changer le mot de passe
            </button>

            <div class="divider">
                <span class="divider-text">ou</span>
            </div>

            <a href="<?= htmlspecialchars($redirect_page) ?>" class="btn btn-secondary" style="text-decoration: none; display: block; line-height: normal;">
                <i class="fas fa-arrow-left"></i> Retour au tableau de bord
            </a>
        </form>
    </div>
</div>

<script>
// Toggle password visibility
document.querySelectorAll('.toggle-password').forEach(button => {
    button.addEventListener('click', function() {
        const targetId = this.dataset.target;
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});

// Password strength checker
const nouveauPassword = document.getElementById('nouveau_password');
const strengthIndicator = document.getElementById('strengthIndicator');
const strengthProgress = document.getElementById('strengthProgress');
const strengthText = document.getElementById('strengthText');
const requirements = document.getElementById('requirements');

nouveauPassword.addEventListener('focus', function() {
    strengthIndicator.classList.add('active');
    requirements.classList.add('active');
});

nouveauPassword.addEventListener('input', function() {
    const password = this.value;
    
    // Check requirements
    const hasLength = password.length >= 8;
    const hasUppercase = /[A-Z]/.test(password);
    const hasLowercase = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);
    const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
    
    // Update requirement indicators
    updateRequirement('req-length', hasLength);
    updateRequirement('req-uppercase', hasUppercase);
    updateRequirement('req-lowercase', hasLowercase);
    updateRequirement('req-number', hasNumber);
    updateRequirement('req-special', hasSpecial);
    
    // Calculate strength
    let strength = 0;
    if (hasLength) strength++;
    if (hasUppercase) strength++;
    if (hasLowercase) strength++;
    if (hasNumber) strength++;
    if (hasSpecial) strength++;
    
    // Update strength indicator
    strengthProgress.className = 'strength-progress';
    strengthText.className = 'strength-text';
    
    if (password.length === 0) {
        strengthProgress.style.width = '0%';
        strengthText.innerHTML = '<i class="fas fa-circle-info"></i><span>Entrez un mot de passe</span>';
    } else if (strength <= 2) {
        strengthProgress.classList.add('weak');
        strengthText.classList.add('weak');
        strengthText.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>Faible</span>';
    } else if (strength <= 4) {
        strengthProgress.classList.add('medium');
        strengthText.classList.add('medium');
        strengthText.innerHTML = '<i class="fas fa-shield-halved"></i><span>Moyen</span>';
    } else {
        strengthProgress.classList.add('strong');
        strengthText.classList.add('strong');
        strengthText.innerHTML = '<i class="fas fa-shield-check"></i><span>Fort - Excellent!</span>';
    }
    
    // Validate input
    if (strength >= 3) {
        this.classList.remove('invalid');
        this.classList.add('valid');
    } else if (password.length > 0) {
        this.classList.remove('valid');
        this.classList.add('invalid');
    } else {
        this.classList.remove('valid', 'invalid');
    }
});

function updateRequirement(id, met) {
    const element = document.getElementById(id);
    const icon = element.querySelector('i');
    
    if (met) {
        element.classList.add('met');
        icon.classList.remove('fa-circle');
        icon.classList.add('fa-circle-check');
    } else {
        element.classList.remove('met');
        icon.classList.remove('fa-circle-check');
        icon.classList.add('fa-circle');
    }
}

// Password match checker
const confirmerPassword = document.getElementById('confirmer_password');
const matchIndicator = document.getElementById('matchIndicator');

confirmerPassword.addEventListener('input', function() {
    const nouveau = nouveauPassword.value;
    const confirmer = this.value;
    
    if (confirmer.length === 0) {
        matchIndicator.innerHTML = '';
        this.classList.remove('valid', 'invalid');
    } else if (nouveau === confirmer) {
        matchIndicator.innerHTML = '<i class="fas fa-circle-check" style="color: var(--success-color);"></i> Les mots de passe correspondent';
        matchIndicator.style.color = 'var(--success-color)';
        this.classList.remove('invalid');
        this.classList.add('valid');
    } else {
        matchIndicator.innerHTML = '<i class="fas fa-circle-xmark" style="color: var(--danger-color);"></i> Les mots de passe ne correspondent pas';
        matchIndicator.style.color = 'var(--danger-color)';
        this.classList.remove('valid');
        this.classList.add('invalid');
    }
});

// Form submission with loading state
document.getElementById('passwordForm').addEventListener('submit', function(e) {
    const submitBtn = document.getElementById('submitBtn');
    submitBtn.classList.add('btn-loading');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Changement en cours...';
});
</script>

</body>
</html>
