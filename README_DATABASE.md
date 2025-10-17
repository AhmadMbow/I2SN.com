# Configuration de la Base de Données I2SN School - PostgreSQL

Ce document explique comment configurer la base de données PostgreSQL pour le système I2SN School.

## 📋 Prérequis

- PostgreSQL 10+ installé
- Accès administrateur à PostgreSQL
- Linux (Ubuntu/Debian recommandé)

## 🚀 Installation Rapide

### 1. Installer PostgreSQL (si nécessaire)

```bash
sudo apt-get update
sudo apt-get install postgresql postgresql-contrib
```

### 2. Démarrer PostgreSQL

```bash
sudo systemctl start postgresql
sudo systemctl enable postgresql  # Pour démarrage automatique
```

### 3. Vérifier l'installation

```bash
pg_isready
```

## 📦 Création de la Base de Données

### Option A: Script Automatique (Recommandé)

```bash
# Rendre le script exécutable
chmod +x setup_database.sh

# Exécuter le script
./setup_database.sh
```

Le script va:
1. Vérifier que PostgreSQL est installé et démarré
2. Créer la base de données `i2sn_school`
3. Créer toutes les tables avec leurs relations
4. Insérer les données initiales
5. Afficher un résumé

### Option B: Création Manuelle

```bash
# Se connecter à PostgreSQL
sudo -u postgres psql

# Créer la base de données
CREATE DATABASE i2sn_school;

# Se connecter à la base de données
\c i2sn_school

# Exécuter le script SQL
\i create_database.sql

# Quitter
\q
```

### Option C: Depuis un utilisateur spécifique

```bash
# Créer la base de données
psql -U votre_utilisateur -h localhost -c "CREATE DATABASE i2sn_school;"

# Exécuter le script
psql -U votre_utilisateur -h localhost -d i2sn_school -f create_database.sql
```

## 📊 Structure de la Base de Données

### Tables Principales

| Table | Description |
|-------|-------------|
| `users` | Utilisateurs du système (admin, professeurs, étudiants, secrétaires) |
| `etudiants` | Informations sur les étudiants |
| `filieres` | Filières d'études (Informatique, MPCI, PC) |
| `niveaux` | Niveaux d'études (L1, L2, L3, M1, M2) |
| `matieres` | Matières enseignées |
| `semestres` | Semestres académiques |
| `emplois` | Emplois du temps |
| `notes` | Notes des étudiants |
| `presences` | Présences des étudiants |
| `messages` | Messages entre utilisateurs |
| `annonces` | Annonces publiques |
| `prof_matieres` | Association professeurs-matières |
| `matiere_filiere_niveau` | Association matières-filières-niveaux |

### Type ENUM

- `statut_presence`: 'present', 'absent'

## 🔧 Configuration PHP

Mettez à jour votre fichier `config.php` avec les informations suivantes:

```php
<?php
$host = 'localhost';
$dbname = 'i2sn_school';
$username = 'postgres';  // ou votre utilisateur PostgreSQL
$password = 'votre_mot_de_passe';
$port = 5432;

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
```

## 👤 Utilisateurs par Défaut

### Administrateur
- **Username**: ahmadmbow
- **Email**: papaahmadmbow@gmail.com
- **Rôle**: admin

### Secrétaire
- **Username**: secretaire
- **Email**: secretaire@gmail.com
- **Rôle**: secretary

### Professeurs
- **Username**: Babacar (Prof. Mbow)
- **Username**: MoustaphaDieng (Prof. Dieng)
- **Username**: MODOU (Prof. Ndongo)

### Étudiants
- **Username**: lamine (Ndongo Lamine)
- **Username**: malang (Cisse Malang)
- **Username**: Astou DIENG
- Et autres...

⚠️ **Note**: Tous les mots de passe sont hashés. Vous devrez les réinitialiser si nécessaire.

## 🔍 Commandes Utiles PostgreSQL

```bash
# Se connecter à la base de données
psql -U postgres -d i2sn_school

# Lister les tables
\dt

# Voir la structure d'une table
\d nom_table

# Compter les enregistrements
SELECT COUNT(*) FROM users;

# Voir tous les étudiants
SELECT u.nom, u.prenom, f.nom as filiere, n.code as niveau 
FROM etudiants e 
JOIN users u ON e.user_id = u.id 
JOIN filieres f ON e.filiere_id = f.id 
JOIN niveaux n ON e.niveau_id = n.id;

# Sauvegarder la base de données
pg_dump -U postgres i2sn_school > backup.sql

# Restaurer depuis une sauvegarde
psql -U postgres -d i2sn_school < backup.sql
```

## 🛠️ Dépannage

### PostgreSQL n'est pas démarré
```bash
sudo systemctl start postgresql
sudo systemctl status postgresql
```

### Erreur d'authentification
Modifiez `/etc/postgresql/*/main/pg_hba.conf`:
```
local   all             all                                     trust
host    all             all             127.0.0.1/32            trust
```
Puis redémarrez:
```bash
sudo systemctl restart postgresql
```

### Port déjà utilisé
Vérifiez le port utilisé:
```bash
sudo netstat -plunt | grep postgres
```

### Créer un nouvel utilisateur PostgreSQL
```bash
sudo -u postgres createuser --interactive --pwprompt votre_utilisateur
```

## 📞 Support

Pour toute question ou problème, contactez l'administrateur système de l'I2SN.

## 📝 Notes

- La base de données contient des données de test
- Les mots de passe sont hashés avec bcrypt (PHP password_hash)
- Les séquences (auto-increment) sont correctement configurées
- Toutes les contraintes de clés étrangères sont en place
- Les suppressions en cascade sont activées où nécessaire

---

**Date de création**: 8 octobre 2025
**Version**: 1.0
**Auteur**: Système I2SN School
