# 🔄 Guide de Migration MySQL → PostgreSQL

Ce guide vous aide à adapter vos fichiers PHP existants de MySQL vers PostgreSQL.

## 📋 Différences Principales

### 1. Connexion à la Base de Données

**Avant (MySQL):**
```php
$conn = mysqli_connect("localhost", "user", "pass", "database");
```

**Après (PostgreSQL):**
```php
require_once 'config.php';
// La variable $pdo est maintenant disponible
```

---

### 2. Requêtes Préparées

**Avant (MySQL avec mysqli):**
```php
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
```

**Après (PostgreSQL avec PDO):**
```php
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $id]);
// ou utiliser la fonction helper:
$result = fetchOne($pdo, "SELECT * FROM users WHERE id = :id", ['id' => $id]);
```

---

### 3. Récupération des Résultats

**Avant (MySQL):**
```php
$row = mysqli_fetch_assoc($result);
$rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
```

**Après (PostgreSQL):**
```php
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
// ou utiliser les helpers:
$row = fetchOne($pdo, $sql, $params);
$rows = fetchAll($pdo, $sql, $params);
```

---

### 4. Dernier ID Inséré

**Avant (MySQL):**
```php
$last_id = mysqli_insert_id($conn);
```

**Après (PostgreSQL):**
```php
$last_id = $pdo->lastInsertId();
// Pour une séquence spécifique:
$last_id = $pdo->lastInsertId('nom_table_id_seq');
```

---

### 5. Nombre de Lignes Affectées

**Avant (MySQL):**
```php
$affected = mysqli_affected_rows($conn);
```

**Après (PostgreSQL):**
```php
$affected = $stmt->rowCount();
```

---

### 6. Échappement de Caractères

**Avant (MySQL):**
```php
$safe = mysqli_real_escape_string($conn, $value);
```

**Après (PostgreSQL):**
```php
// Utiliser les requêtes préparées (automatique)
$stmt = $pdo->prepare("INSERT INTO users (nom) VALUES (:nom)");
$stmt->execute(['nom' => $value]);
```

---

### 7. Auto-Increment

**Avant (MySQL):**
```sql
id INT AUTO_INCREMENT PRIMARY KEY
```

**Après (PostgreSQL):**
```sql
id SERIAL PRIMARY KEY
-- ou
id INTEGER PRIMARY KEY GENERATED ALWAYS AS IDENTITY
```

---

### 8. Gestion des Erreurs

**Avant (MySQL):**
```php
if (!$result) {
    die("Erreur: " . mysqli_error($conn));
}
```

**Après (PostgreSQL):**
```php
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
} catch(PDOException $e) {
    error_log("Erreur SQL: " . $e->getMessage());
    die("Une erreur est survenue");
}
```

---

### 9. Transactions

**Avant (MySQL):**
```php
mysqli_begin_transaction($conn);
// requêtes...
mysqli_commit($conn);
// ou mysqli_rollback($conn);
```

**Après (PostgreSQL):**
```php
$pdo->beginTransaction();
try {
    // requêtes...
    $pdo->commit();
} catch(Exception $e) {
    $pdo->rollBack();
    throw $e;
}
// ou utiliser les helpers:
beginTransaction($pdo);
// ...
commitTransaction($pdo);
```

---

### 10. LIMIT et OFFSET

**Identique dans les deux:**
```sql
SELECT * FROM users LIMIT 10 OFFSET 20;
```

---

### 11. Concaténation de Chaînes

**Avant (MySQL):**
```sql
SELECT CONCAT(nom, ' ', prenom) as nom_complet FROM users;
```

**Après (PostgreSQL):**
```sql
SELECT nom || ' ' || prenom as nom_complet FROM users;
-- ou CONCAT fonctionne aussi
SELECT CONCAT(nom, ' ', prenom) as nom_complet FROM users;
```

---

### 12. Dates et Temps

**Avant (MySQL):**
```sql
SELECT NOW(), CURDATE(), CURTIME();
```

**Après (PostgreSQL):**
```sql
SELECT CURRENT_TIMESTAMP, CURRENT_DATE, CURRENT_TIME;
-- ou NOW() fonctionne aussi
SELECT NOW();
```

---

### 13. BOOLEAN

**Avant (MySQL):**
```sql
-- MySQL utilise TINYINT(1)
lu TINYINT(1) DEFAULT 0
```

**Après (PostgreSQL):**
```sql
lu BOOLEAN DEFAULT false
```

En PHP:
```php
// PostgreSQL retourne true/false
if ($row['lu'] === true) { }
```

---

### 14. Guillemets

**Important en PostgreSQL:**
```sql
-- Identifiants (tables, colonnes): guillemets doubles ou sans
SELECT "nom" FROM users;
SELECT nom FROM users;

-- Valeurs de chaînes: guillemets simples UNIQUEMENT
SELECT * FROM users WHERE nom = 'Dupont';

-- Pour échapper un guillemet simple:
'L''étudiant'  -- Résultat: L'étudiant
```

---

## 🔧 Exemple de Migration Complète

### Fichier PHP Original (MySQL):

```php
<?php
$conn = mysqli_connect("localhost", "root", "pass", "school");

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = mysqli_fetch_assoc($result);

echo $user['nom'];
?>
```

### Fichier PHP Migré (PostgreSQL):

```php
<?php
require_once 'config.php';

$id = $_GET['id'];
$user = fetchOne($pdo, "SELECT * FROM users WHERE id = :id", ['id' => $id]);

echo escape($user['nom']);
?>
```

---

## 📝 Checklist de Migration

### Fichiers à Modifier:

- [ ] `config.php` → Utiliser la nouvelle version PostgreSQL
- [ ] Tous les fichiers PHP utilisant la base de données

### Pour chaque fichier PHP:

1. [ ] Remplacer `mysqli_connect` par `require_once 'config.php'`
2. [ ] Remplacer `mysqli_query` par `executeQuery` ou `fetchAll`
3. [ ] Remplacer `mysqli_fetch_assoc` par `fetch()` ou `fetchOne()`
4. [ ] Remplacer `?` par `:nom_param` dans les requêtes préparées
5. [ ] Remplacer `bind_param` par `execute(['param' => $value])`
6. [ ] Remplacer `mysqli_insert_id` par `lastInsertId()`
7. [ ] Remplacer `mysqli_affected_rows` par `rowCount()`
8. [ ] Ajouter `try-catch` pour la gestion d'erreurs
9. [ ] Remplacer `TINYINT(1)` logique par `BOOLEAN`
10. [ ] Vérifier les guillemets dans les requêtes SQL

---

## 🔍 Outils de Vérification

### 1. Trouver tous les fichiers PHP:
```bash
find /home/ahmadmbow/I2SN_SCHOOL -name "*.php"
```

### 2. Chercher les connexions MySQL:
```bash
grep -r "mysqli_connect\|mysql_connect" *.php
```

### 3. Chercher les requêtes MySQL:
```bash
grep -r "mysqli_query\|mysql_query" *.php
```

### 4. Tester chaque page:
```bash
php -l fichier.php  # Vérifier la syntaxe
```

---

## 🎯 Fichiers Prioritaires à Migrer

D'après votre projet, voici les fichiers à vérifier:

1. **config.php** ✅ DÉJÀ FAIT
2. **login.php**
3. **admin_dashboard.php**
4. **teacher_dashboard.php**
5. **student_dashboard.php**
6. **secretary_dashboard.php**
7. **gerer_personnes.php**
8. **gerer_notes.php**
9. **gerer_emplois.php**
10. **gerer_annonces.php**
11. **enregistrer_presence.php**
12. **envoyer_message.php**
13. **student_messages.php**
14. **notes_etudiant.php**
15. **generer_bulletin.php**

---

## ⚠️ Pièges Courants

### 1. Les guillemets simples pour les chaînes
```sql
-- ❌ Mauvais
WHERE nom = "Dupont"

-- ✅ Correct
WHERE nom = 'Dupont'
```

### 2. Les séquences pour AUTO_INCREMENT
```php
// Pour obtenir le dernier ID après INSERT
$id = $pdo->lastInsertId('users_id_seq');
```

### 3. Boolean vs Integer
```php
// PostgreSQL retourne des booléens
if ($row['lu']) { }  // ✅ Correct
if ($row['lu'] == 1) { }  // ❌ Ne fonctionnera pas
```

### 4. LIMIT sans ORDER BY
```sql
-- PostgreSQL peut retourner des résultats dans un ordre imprévisible
-- Toujours ajouter ORDER BY avec LIMIT
SELECT * FROM users ORDER BY id LIMIT 10;
```

---

## 🧪 Script de Test de Migration

Créez un fichier `test_migration.php`:

```php
<?php
require_once 'config.php';

echo "<h1>Test de Migration</h1>";

// Test 1: Connexion
try {
    $test = fetchOne($pdo, "SELECT 1 as test");
    echo "✅ Connexion OK<br>";
} catch(Exception $e) {
    echo "❌ Connexion échouée: " . $e->getMessage() . "<br>";
}

// Test 2: Lecture
try {
    $users = fetchAll($pdo, "SELECT COUNT(*) as count FROM users");
    echo "✅ Lecture OK (" . $users[0]['count'] . " utilisateurs)<br>";
} catch(Exception $e) {
    echo "❌ Lecture échouée<br>";
}

// Test 3: Insertion
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu) VALUES (:titre, :contenu)");
    $stmt->execute(['titre' => 'Test', 'contenu' => 'Test migration']);
    $id = $pdo->lastInsertId('annonces_id_seq');
    $pdo->rollBack();  // Annuler pour ne pas polluer
    echo "✅ Insertion OK (ID: $id)<br>";
} catch(Exception $e) {
    $pdo->rollBack();
    echo "❌ Insertion échouée<br>";
}

echo "<p>Migration testée avec succès!</p>";
?>
```

---

## 📞 Support

Si vous rencontrez des problèmes durant la migration:
1. Consultez les logs PostgreSQL: `/var/log/postgresql/`
2. Activez le mode debug dans config.php
3. Utilisez `test_connection.php` pour vérifier la base
4. Consultez la documentation PostgreSQL: https://www.postgresql.org/docs/

---

**Date:** 8 octobre 2025
**Version:** 1.0
