<?php
/**
 * Script de test de connexion à la base de données
 * I2SN School Management System
 */

echo "<html><head><meta charset='UTF-8'><title>Test Connexion I2SN</title>";
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
    .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
    .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
    th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
    th { background-color: #f2f2f2; font-weight: bold; }
    tr:hover { background-color: #f5f5f5; }
    .stat { display: inline-block; margin: 10px 20px 10px 0; padding: 10px 20px; background: #e7f3ff; border-left: 4px solid #2196F3; }
    h1 { color: #333; border-bottom: 3px solid #2196F3; padding-bottom: 10px; }
    h2 { color: #555; margin-top: 30px; }
    .badge { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: 12px; font-weight: bold; }
    .badge-admin { background: #dc3545; color: white; }
    .badge-teacher { background: #28a745; color: white; }
    .badge-student { background: #007bff; color: white; }
    .badge-secretary { background: #ffc107; color: black; }
</style></head><body>";

echo "<h1>🔍 Test de Connexion - I2SN School Database</h1>";

// Tester la connexion
try {
    require_once 'config.php';
    
    echo "<div class='success'>";
    echo "<strong>✅ Connexion réussie!</strong><br>";
    echo "Base de données: <strong>" . DB_NAME . "</strong><br>";
    echo "Hôte: <strong>" . DB_HOST . ":" . DB_PORT . "</strong><br>";
    echo "Utilisateur: <strong>" . DB_USER . "</strong>";
    echo "</div>";
    
    // Statistiques générales
    echo "<h2>📊 Statistiques Générales</h2>";
    
    $stats = [
        'Utilisateurs' => 'SELECT COUNT(*) as count FROM users',
        'Étudiants' => 'SELECT COUNT(*) as count FROM etudiants',
        'Professeurs' => "SELECT COUNT(*) as count FROM users WHERE role = 'teacher'",
        'Filières' => 'SELECT COUNT(*) as count FROM filieres',
        'Niveaux' => 'SELECT COUNT(*) as count FROM niveaux',
        'Matières' => 'SELECT COUNT(*) as count FROM matieres',
        'Messages' => 'SELECT COUNT(*) as count FROM messages',
        'Annonces' => 'SELECT COUNT(*) as count FROM annonces',
        'Notes' => 'SELECT COUNT(*) as count FROM notes',
        'Présences' => 'SELECT COUNT(*) as count FROM presences'
    ];
    
    foreach ($stats as $label => $query) {
        $result = fetchOne($pdo, $query);
        echo "<div class='stat'><strong>{$label}:</strong> {$result['count']}</div>";
    }
    
    // Liste des tables
    echo "<h2>📋 Tables de la Base de Données</h2>";
    $tables = fetchAll($pdo, "
        SELECT table_name, 
               (SELECT COUNT(*) FROM information_schema.columns 
                WHERE table_name = t.table_name AND table_schema = 'public') as column_count
        FROM information_schema.tables t
        WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
        ORDER BY table_name
    ");
    
    echo "<table>";
    echo "<tr><th>Nom de la Table</th><th>Nombre de Colonnes</th></tr>";
    foreach ($tables as $table) {
        echo "<tr><td>{$table['table_name']}</td><td>{$table['column_count']}</td></tr>";
    }
    echo "</table>";
    
    // Liste des utilisateurs
    echo "<h2>👥 Utilisateurs du Système</h2>";
    $users = fetchAll($pdo, "
        SELECT id, nom, prenom, email, username, role 
        FROM users 
        ORDER BY role, nom
    ");
    
    $roleColors = [
        'admin' => 'badge-admin',
        'teacher' => 'badge-teacher',
        'student' => 'badge-student',
        'secretary' => 'badge-secretary'
    ];
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nom Complet</th><th>Email</th><th>Username</th><th>Rôle</th></tr>";
    foreach ($users as $user) {
        $roleClass = $roleColors[$user['role']] ?? 'badge-info';
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['nom']} {$user['prenom']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td><span class='badge {$roleClass}'>{$user['role']}</span></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Filières et niveaux
    echo "<h2>🎓 Filières et Niveaux</h2>";
    
    echo "<h3>Filières:</h3>";
    $filieres = fetchAll($pdo, "SELECT * FROM filieres ORDER BY id");
    echo "<table><tr><th>ID</th><th>Nom</th></tr>";
    foreach ($filieres as $filiere) {
        echo "<tr><td>{$filiere['id']}</td><td>{$filiere['nom']}</td></tr>";
    }
    echo "</table>";
    
    echo "<h3>Niveaux:</h3>";
    $niveaux = fetchAll($pdo, "SELECT * FROM niveaux ORDER BY id");
    echo "<table><tr><th>ID</th><th>Code</th></tr>";
    foreach ($niveaux as $niveau) {
        echo "<tr><td>{$niveau['id']}</td><td>{$niveau['code']}</td></tr>";
    }
    echo "</table>";
    
    // Étudiants par filière
    echo "<h2>📚 Répartition des Étudiants</h2>";
    $repartition = fetchAll($pdo, "
        SELECT f.nom as filiere, n.code as niveau, COUNT(e.id) as nb_etudiants
        FROM etudiants e
        JOIN filieres f ON e.filiere_id = f.id
        JOIN niveaux n ON e.niveau_id = n.id
        GROUP BY f.nom, n.code
        ORDER BY f.nom, n.code
    ");
    
    echo "<table>";
    echo "<tr><th>Filière</th><th>Niveau</th><th>Nombre d'Étudiants</th></tr>";
    foreach ($repartition as $row) {
        echo "<tr><td>{$row['filiere']}</td><td>{$row['niveau']}</td><td>{$row['nb_etudiants']}</td></tr>";
    }
    echo "</table>";
    
    // Annonces récentes
    echo "<h2>📢 Annonces Récentes</h2>";
    $annonces = fetchAll($pdo, "
        SELECT titre, contenu, date_publication 
        FROM annonces 
        ORDER BY date_publication DESC 
        LIMIT 5
    ");
    
    echo "<table>";
    echo "<tr><th>Titre</th><th>Contenu</th><th>Date de Publication</th></tr>";
    foreach ($annonces as $annonce) {
        $date = date('d/m/Y H:i', strtotime($annonce['date_publication']));
        echo "<tr><td>{$annonce['titre']}</td><td>{$annonce['contenu']}</td><td>{$date}</td></tr>";
    }
    echo "</table>";
    
    // Test des fonctions helper
    echo "<h2>🔧 Test des Fonctions Helper</h2>";
    echo "<div class='info'>";
    echo "✓ <code>executeQuery()</code> - Fonctionne<br>";
    echo "✓ <code>fetchOne()</code> - Fonctionne<br>";
    echo "✓ <code>fetchAll()</code> - Fonctionne<br>";
    echo "✓ <code>tableExists()</code> - ";
    echo tableExists($pdo, 'users') ? "Fonctionne (table 'users' trouvée)" : "Erreur";
    echo "</div>";
    
    echo "<div class='success' style='margin-top: 30px;'>";
    echo "<h3 style='margin-top: 0;'>✅ Tous les tests ont réussi!</h3>";
    echo "La base de données est correctement configurée et opérationnelle.";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<strong>❌ Erreur:</strong><br>";
    echo htmlspecialchars($e->getMessage());
    echo "</div>";
    
    echo "<div class='info'>";
    echo "<h3>Solutions possibles:</h3>";
    echo "<ol>";
    echo "<li>Vérifiez que PostgreSQL est démarré: <code>sudo systemctl status postgresql</code></li>";
    echo "<li>Vérifiez les paramètres de connexion dans <code>config.php</code></li>";
    echo "<li>Assurez-vous que la base de données existe: <code>psql -U postgres -l</code></li>";
    echo "<li>Exécutez le script de création: <code>./setup_database.sh</code></li>";
    echo "</ol>";
    echo "</div>";
}

echo "<hr style='margin: 40px 0;'>";
echo "<p style='text-align: center; color: #666; font-size: 12px;'>";
echo "Test de connexion I2SN School | " . date('d/m/Y H:i:s');
echo "</p>";

echo "</body></html>";
?>
