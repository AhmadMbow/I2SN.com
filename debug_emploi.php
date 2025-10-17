<?php
session_start();
require 'config.php';

// Activer l'affichage des erreurs pour le débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🔍 DEBUG - Ajouter Emploi du Temps</h1>";
echo "<hr>";

echo "<h2>📋 Test 1 : Variables POST reçues</h2>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<strong>✅ Requête POST détectée</strong><br>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    echo "<h3>Vérification des champs :</h3>";
    echo "action: " . (isset($_POST['action']) ? $_POST['action'] : 'NON DÉFINI') . "<br>";
    echo "filiere: " . (isset($_POST['filiere']) ? $_POST['filiere'] : 'NON DÉFINI') . "<br>";
    echo "niveau: " . (isset($_POST['niveau']) ? $_POST['niveau'] : 'NON DÉFINI') . "<br>";
    echo "jour: " . (isset($_POST['jour']) ? $_POST['jour'] : 'NON DÉFINI') . "<br>";
    echo "creneau1: " . (isset($_POST['creneau1']) ? $_POST['creneau1'] : 'NON DÉFINI') . "<br>";
    echo "creneau2: " . (isset($_POST['creneau2']) ? $_POST['creneau2'] : 'NON DÉFINI') . "<br>";
    echo "creneau3: " . (isset($_POST['creneau3']) ? $_POST['creneau3'] : 'NON DÉFINI') . "<br>";
    echo "creneau4: " . (isset($_POST['creneau4']) ? $_POST['creneau4'] : 'NON DÉFINI') . "<br>";
} else {
    echo "<strong>❌ Aucune requête POST détectée</strong><br>";
    echo "Method: " . $_SERVER['REQUEST_METHOD'] . "<br>";
}

echo "<hr>";
echo "<h2>📊 Test 2 : Structure de la table emplois</h2>";
try {
    $stmt = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'emplois' ORDER BY ordinal_position");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Colonne</th><th>Type</th></tr>";
    foreach ($columns as $col) {
        echo "<tr><td>{$col['column_name']}</td><td>{$col['data_type']}</td></tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
}

echo "<hr>";
echo "<h2>🔄 Test 3 : Emplois existants</h2>";
try {
    $stmt = $pdo->query("SELECT e.*, f.nom as filiere_nom, n.code as niveau_code FROM emplois e 
                         LEFT JOIN filieres f ON e.filiere_id = f.id 
                         LEFT JOIN niveaux n ON e.niveau_id = n.id 
                         ORDER BY e.id DESC LIMIT 10");
    $emplois = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total emplois : " . count($emplois) . "<br><br>";
    
    if (count($emplois) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Filière</th><th>Niveau</th><th>Jour</th><th>Créneaux</th></tr>";
        foreach ($emplois as $emp) {
            echo "<tr>";
            echo "<td>{$emp['id']}</td>";
            echo "<td>{$emp['filiere_nom']}</td>";
            echo "<td>{$emp['niveau_code']}</td>";
            echo "<td>{$emp['jour']}</td>";
            echo "<td>{$emp['creneau1']}, {$emp['creneau2']}, {$emp['creneau3']}, {$emp['creneau4']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "Aucun emploi du temps trouvé dans la base de données.";
    }
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage();
}

echo "<hr>";
echo "<h2>✏️ Test 4 : Tentative d'insertion manuelle</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_insert'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO emplois (filiere_id, niveau_id, jour, creneau1, creneau2, creneau3, creneau4) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([1, 1, 'lundi', 1, 0, 2, 0]);
        
        if ($result) {
            echo "✅ <strong>Insertion manuelle réussie !</strong><br>";
            echo "ID inséré : " . $pdo->lastInsertId() . "<br>";
        } else {
            echo "❌ Échec de l'insertion<br>";
            print_r($stmt->errorInfo());
        }
    } catch (Exception $e) {
        echo "❌ Erreur lors de l'insertion : " . $e->getMessage();
    }
}

?>

<hr>
<h2>🧪 Test 5 : Formulaire de test</h2>
<form method="POST">
    <button type="submit" name="test_insert" value="1" style="padding: 10px 20px; background: #43e97b; color: white; border: none; border-radius: 5px; cursor: pointer;">
        Tester une insertion manuelle
    </button>
</form>

<hr>
<h2>🔙 Actions</h2>
<a href="ajouter_emploi.php" style="padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; display: inline-block;">Retour au formulaire</a>
<a href="gerer_emplois.php" style="padding: 10px 20px; background: #4facfe; color: white; text-decoration: none; border-radius: 5px; display: inline-block; margin-left: 10px;">Voir les emplois</a>

<style>
    body {
        font-family: Arial, sans-serif;
        padding: 20px;
        background: #f5f5f5;
    }
    h1 { color: #667eea; }
    h2 { color: #4facfe; margin-top: 20px; }
    table { background: white; }
    pre {
        background: #2d3748;
        color: #f7fafc;
        padding: 15px;
        border-radius: 5px;
        overflow-x: auto;
    }
</style>
