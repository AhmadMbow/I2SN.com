<?php
require_once 'config.php';

try {
    $pdo = new PDO("pgsql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connexion réussie\n\n";
    
    // Lister toutes les tables
    $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "📋 Tables dans la base de données:\n";
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
    echo "\n🔍 Recherche de tables d'emplois du temps:\n";
    foreach ($tables as $table) {
        if (stripos($table, 'emploi') !== false) {
            echo "  ✓ $table\n";
            
            // Compter les enregistrements
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "    Nombre d'enregistrements: $count\n";
            
            // Afficher la structure si c'est emplois_creneaux
            if ($table === 'emplois_creneaux') {
                echo "    Colonnes:\n";
                $columns = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'emplois_creneaux'")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($columns as $col) {
                    echo "      - $col\n";
                }
            }
        }
    }
    
    // Vérifier la matière ID 3
    echo "\n🔍 Vérification de la matière ID=3:\n";
    $notesCount = $pdo->query("SELECT COUNT(*) FROM notes WHERE matiere_id = 3")->fetchColumn();
    echo "  Notes: $notesCount\n";
    
    if (in_array('emplois_creneaux', $tables)) {
        $emploisCount = $pdo->query("SELECT COUNT(*) FROM emplois_creneaux WHERE matiere_id = 3")->fetchColumn();
        echo "  Emplois_creneaux: $emploisCount\n";
    } else {
        echo "  ⚠️ Table emplois_creneaux n'existe pas!\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
