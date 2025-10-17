<?php
require 'config.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Location: login.php');
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Supprimer d'abord les dépendances (ex: prof_matieres, etudiants)
    $pdo->prepare("DELETE FROM prof_matieres WHERE professeur_id = :id")->execute(['id' => $id]);
    $pdo->prepare("DELETE FROM etudiants WHERE user_id = :id")->execute(['id' => $id]);

    // Supprimer l'utilisateur
    $pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $id]);
}

header('Location: gerer_personnes.php');
exit;
