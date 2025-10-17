<?php
session_start();
require 'config.php';

$matiere_id = $_POST['matiere_id'] ?? null;
$presents = $_POST['presents'] ?? []; // tableau des IDs étudiants cochés présents
$professeur_id = $_SESSION['user_id'] ?? null;

if (!$matiere_id || !$professeur_id) {
    die("Données manquantes.");
}

$date = date('Y-m-d');

try {
    // Récupérer tous les étudiants de la matière (ou mieux, du formulaire)
    // Ici on suppose que la liste des étudiants est passée dans un champ caché ou récupérée autrement.
    // Pour l'exemple, on va supposer que la liste des étudiants est passée via un champ 'etudiants[]'.
    $etudiants = $_POST['etudiants'] ?? [];

    if (empty($etudiants)) {
        die("Liste des étudiants manquante.");
    }

    foreach ($etudiants as $etudiant_id) {
        $etat = in_array($etudiant_id, $presents) ? 'present' : 'absent';

        // Insertion avec ON CONFLICT pour mettre à jour si déjà existant
         $stmt = $pdo->prepare("
        INSERT INTO presences (etudiant_id, matiere_id, date, statut)
        VALUES (?, ?, ?, ?)
        ON CONFLICT (etudiant_id, matiere_id, date)
        DO UPDATE SET statut = EXCLUDED.statut
    ");
    $stmt->execute([$etudiant_id, $matiere_id, $date, strtolower($etat)]);
    
        // Si absent, compter les absences pour bloquer examen
        if ($etat === 'absent') {
            $countStmt = $pdo->prepare("
                SELECT COUNT(*) FROM presences 
                WHERE etudiant_id = ? AND matiere_id = ? AND statut = 'absent'
            ");
            $countStmt->execute([$etudiant_id, $matiere_id]);
            $nb_absences = $countStmt->fetchColumn();

            if ($nb_absences >= 3) {
                $blockStmt = $pdo->prepare("
                    INSERT INTO examens_blocages (etudiant_id, matiere_id, bloque)
                    VALUES (?, ?, TRUE)
                    ON CONFLICT (etudiant_id, matiere_id)
                    DO UPDATE SET bloque = TRUE
                ");
                $blockStmt->execute([$etudiant_id, $matiere_id]);
            }
        }
    }
     header("Location: presence_liste.php");
    exit;
    echo "Présences enregistrées avec succès.";
     // Redirection après succès
   
} catch (PDOException $e) {
    echo "Erreur lors de l'enregistrement : " . $e->getMessage();
}
