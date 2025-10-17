<?php
session_start();
require 'config.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['email'] = $user['email'];

        if ($user['role'] === 'secretary') {
            header('Location: secretary_dashboard.php');
            exit;
        } else if ($user['role'] === 'teacher') {
            header('Location: teacher_dashboard.php');
            exit;
        } else if ($user['role'] === 'admin') {
            header('Location: admin_dashboard.php');
            exit;
        } else if ($user['role'] === 'student') {
            $_SESSION['filiere'] = $user['filiere'] ?? null;
            $_SESSION['niveau'] = $user['niveau'] ?? null;
            header('Location: student_dashboard.php');
            exit;
        } else {
            // Pour tout autre rôle non prévu
            header('Location: Etudiants.php?erreur=1');
            exit;
        }
    } else {
        // Mauvais identifiants
        header('Location: Etudiants.php?erreur=1');
        exit;
    }
}
?>
