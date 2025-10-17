<?php
session_start();
require 'config.php';

// Vérifier que l'utilisateur est connecté en tant que secrétaire
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'secretary') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Accès non autorisé']);
    exit;
}

header('Content-Type: application/json');

try {
    // Récupérer les paramètres
    $etudiant_id = isset($_GET['etudiant_id']) ? intval($_GET['etudiant_id']) : 0;
    $semestre_id = isset($_GET['semestre_id']) ? intval($_GET['semestre_id']) : 0;
    
    if ($etudiant_id === 0) {
        echo json_encode(['error' => 'ID étudiant manquant']);
        exit;
    }
    
    // Récupérer les informations de l'étudiant
    $stmt = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom, u.email, u.username,
               COALESCE(f.nom, 'Non assigné') AS filiere_nom, 
               COALESCE(n.code, 'N/A') AS niveau_code,
               e.filiere_id, e.niveau_id
        FROM users u
        LEFT JOIN etudiants e ON u.id = e.user_id
        LEFT JOIN filieres f ON e.filiere_id = f.id
        LEFT JOIN niveaux n ON e.niveau_id = n.id
        WHERE u.id = :etudiant_id AND u.role = 'student'
    ");
    $stmt->execute(['etudiant_id' => $etudiant_id]);
    $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$etudiant) {
        echo json_encode(['error' => 'Étudiant non trouvé']);
        exit;
    }
    
    // Construire la requête des notes
    $query = "
        SELECT n.id, n.note, n.date_saisie,
               m.nom AS matiere_nom,
               s.nom AS semestre_nom,
               s.id AS semestre_id
        FROM notes n
        JOIN matieres m ON n.matiere_id = m.id
        LEFT JOIN semestres s ON n.semestre_id = s.id
        WHERE n.etudiant_id = :etudiant_id
    ";
    
    $params = ['etudiant_id' => $etudiant_id];
    
    // Filtrer par semestre si spécifié
    if ($semestre_id > 0) {
        $query .= " AND n.semestre_id = :semestre_id";
        $params['semestre_id'] = $semestre_id;
    }
    
    $query .= " ORDER BY m.nom ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer la moyenne
    $moyenne = null;
    if (count($notes) > 0) {
        $total = 0;
        foreach ($notes as $note) {
            $total += floatval($note['note']);
        }
        $moyenne = $total / count($notes);
    }
    
    // Récupérer le nom du semestre si filtré
    $semestre_nom = null;
    if ($semestre_id > 0) {
        $stmt = $pdo->prepare("SELECT nom FROM semestres WHERE id = :id");
        $stmt->execute(['id' => $semestre_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            $semestre_nom = $result['nom'];
        }
    }
    
    // Retourner les données en JSON
    echo json_encode([
        'success' => true,
        'etudiant' => $etudiant,
        'notes' => $notes,
        'moyenne' => $moyenne,
        'semestre' => $semestre_nom,
        'semestre_id' => $semestre_id
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    echo json_encode(['error' => 'Erreur de base de données : ' . $e->getMessage()]);
}
?>
