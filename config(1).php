<?php
// config.php
$host = 'localhost';  
$db = 'afjqtuev_i2sn';
$user = 'afjqtuev_admin';
$pass = "XC3TzxsNSZh'HxT"; // mot de passe avec apostrophe => utilise des guillemets doubles

try {
    $dsn = "pgsql:host=$host;port=5432;dbname=$db;";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    // echo "Connexion PostgreSQL réussie 🎉";
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
