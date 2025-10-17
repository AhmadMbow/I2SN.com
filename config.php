<?php
/**
 * Fichier de configuration de la base de données PostgreSQL
 * I2SN School Management System
 * Date: 8 octobre 2025
 */

// Configuration de la base de données PostgreSQL
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'i2sn_school');
define('DB_USER', 'ahmadmbow');  // Votre utilisateur système
define('DB_PASS', 'i2sn2025');   // Mot de passe

// Configuration du fuseau horaire
date_default_timezone_set('Africa/Dakar');

// Configuration de l'affichage des erreurs (désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    // Connexion à PostgreSQL avec PDO
    // Utilisation du socket Unix pour éviter les problèmes d'authentification
    $dsn = "pgsql:host=/var/run/postgresql;dbname=" . DB_NAME;
    
    // Essayer d'abord avec l'utilisateur courant (authentification peer)
    try {
        $pdo = new PDO($dsn, get_current_user(), '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false
        ]);
    } catch(PDOException $e) {
        // Si ça échoue, essayer avec les paramètres configurés
        $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false
        ]);
    }
    
    // Message de succès (à commenter en production)
    // echo "Connexion à la base de données établie avec succès!<br>";
    
} catch(PDOException $e) {
    // Log l'erreur (en production, ne pas afficher les détails)
    error_log("Erreur de connexion à la base de données: " . $e->getMessage());
    
    // Message générique pour l'utilisateur
    die("
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
            <h2 style='color: #d9534f;'>⚠️ Erreur de connexion à la base de données</h2>
            <p>Impossible de se connecter à la base de données. Veuillez vérifier:</p>
            <ul>
                <li>PostgreSQL est démarré: <code>sudo systemctl status postgresql</code></li>
                <li>Les identifiants dans config.php sont corrects</li>
                <li>La base de données 'i2sn_school' existe</li>
                <li>L'utilisateur a les permissions nécessaires</li>
            </ul>
            <p style='color: #666; font-size: 12px;'>Détails (mode développement): " . htmlspecialchars($e->getMessage()) . "</p>
        </div>
    ");
}

/**
 * Fonction helper pour exécuter des requêtes préparées
 */
function executeQuery($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch(PDOException $e) {
        error_log("Erreur SQL: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Fonction helper pour obtenir un seul résultat
 */
function fetchOne($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->fetch();
}

/**
 * Fonction helper pour obtenir tous les résultats
 */
function fetchAll($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->fetchAll();
}

/**
 * Fonction helper pour obtenir le nombre de lignes affectées
 */
function getRowCount($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt->rowCount();
}

/**
 * Fonction pour vérifier si une table existe
 */
function tableExists($pdo, $tableName) {
    $sql = "SELECT EXISTS (
        SELECT FROM information_schema.tables 
        WHERE table_schema = 'public' 
        AND table_name = :table_name
    )";
    $result = fetchOne($pdo, $sql, ['table_name' => $tableName]);
    return $result['exists'];
}

/**
 * Fonction pour démarrer une transaction
 */
function beginTransaction($pdo) {
    return $pdo->beginTransaction();
}

/**
 * Fonction pour valider une transaction
 */
function commitTransaction($pdo) {
    return $pdo->commit();
}

/**
 * Fonction pour annuler une transaction
 */
function rollbackTransaction($pdo) {
    return $pdo->rollBack();
}

/**
 * Constantes pour les rôles utilisateurs
 */
define('ROLE_ADMIN', 'admin');
define('ROLE_TEACHER', 'teacher');
define('ROLE_STUDENT', 'student');
define('ROLE_SECRETARY', 'secretary');

/**
 * Fonction pour démarrer une session si elle n'est pas déjà démarrée
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Fonction pour vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Fonction pour vérifier le rôle de l'utilisateur
 */
function hasRole($role) {
    startSession();
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Fonction pour rediriger vers la page de connexion
 */
function redirectToLogin() {
    header('Location: login.php');
    exit();
}

/**
 * Fonction pour sécuriser les sorties HTML
 */
function escape($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Fonction pour logger les erreurs
 */
function logError($message, $context = []) {
    $logMessage = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $logMessage .= " - Context: " . json_encode($context);
    }
    error_log($logMessage . PHP_EOL, 3, __DIR__ . '/logs/error.log');
}

// Créer le dossier logs si nécessaire
if (!file_exists(__DIR__ . '/logs')) {
    mkdir(__DIR__ . '/logs', 0755, true);
}

?>
