# 📦 Fichiers Créés pour la Base de Données PostgreSQL

## ✅ Résumé des Fichiers

### 1. **create_database.sql** ⭐ PRINCIPAL
Script SQL complet pour créer:
- Toutes les tables (13 tables)
- Type ENUM (statut_presence)
- Toutes les relations (clés étrangères)
- Toutes les données initiales
- Configuration des séquences

**Utilisation:**
```bash
psql -U postgres -d i2sn_school -f create_database.sql
```

---

### 2. **setup_database.sh** ⭐ RECOMMANDÉ
Script bash automatique pour:
- Vérifier PostgreSQL
- Créer la base de données
- Exécuter le script SQL
- Vérifier l'installation

**Utilisation:**
```bash
chmod +x setup_database.sh
./setup_database.sh
```

---

### 3. **config.php** ⭐ CONFIGURATION
Fichier de configuration PHP avec:
- Connexion PDO à PostgreSQL
- Fonctions helper (executeQuery, fetchOne, fetchAll, etc.)
- Gestion des erreurs
- Fonctions de session et sécurité

**À configurer:**
```php
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
```

---

### 4. **test_connection.php** 🔍 TEST
Page web interactive pour:
- Tester la connexion
- Afficher les statistiques
- Lister toutes les tables
- Voir les utilisateurs
- Afficher la répartition des étudiants
- Tester les fonctions helper

**Utilisation:**
```bash
php -S localhost:8000
# Ouvrir http://localhost:8000/test_connection.php
```

---

### 5. **README_DATABASE.md** 📖 DOCUMENTATION
Documentation complète incluant:
- Instructions d'installation
- Structure de la base de données
- Utilisateurs par défaut
- Commandes PostgreSQL utiles
- Guide de dépannage

---

### 6. **QUICKSTART.md** 🚀 GUIDE RAPIDE
Guide de démarrage en 3 étapes:
- Installation PostgreSQL
- Création de la base
- Configuration PHP
- Vérification

---

## 🎯 Structure de la Base de Données

### Tables Créées (13):
1. **users** - Utilisateurs du système
2. **etudiants** - Informations étudiants
3. **filieres** - Filières (Informatique, MPCI, PC)
4. **niveaux** - Niveaux (L1-M2)
5. **semestres** - Semestres académiques
6. **matieres** - Matières enseignées
7. **annonces** - Annonces publiques
8. **emplois** - Emplois du temps
9. **messages** - Messages entre utilisateurs
10. **notes** - Notes des étudiants
11. **presences** - Présences aux cours
12. **prof_matieres** - Association profs-matières
13. **matiere_filiere_niveau** - Association matières-filières-niveaux

### Type ENUM:
- **statut_presence**: 'present', 'absent'

---

## 📊 Données Initiales

### Utilisateurs (12):
- 1 Administrateur (ahmadmbow)
- 2 Secrétaires
- 3 Professeurs
- 6 Étudiants

### Autres données:
- 3 Filières
- 5 Niveaux (L1, L2, L3, M1, M2)
- 2 Semestres
- 2 Matières
- 3 Annonces
- 10 Emplois du temps
- 4 Messages
- Diverses notes et présences

---

## 🚀 Installation Rapide

### Option 1: Script Automatique (RECOMMANDÉ)
```bash
cd /home/ahmadmbow/I2SN_SCHOOL
./setup_database.sh
```

### Option 2: Manuel
```bash
# Créer la base
sudo -u postgres psql -c "CREATE DATABASE i2sn_school;"

# Importer le schéma
sudo -u postgres psql -d i2sn_school -f create_database.sql

# Tester
php test_connection.php
```

---

## 🔧 Configuration Requise

### Système:
- Linux (Ubuntu/Debian recommandé)
- PostgreSQL 10+
- PHP 7.4+ avec extension pdo_pgsql

### Vérifier les extensions PHP:
```bash
php -m | grep pdo_pgsql
```

Si manquant:
```bash
sudo apt-get install php-pgsql
```

---

## ✅ Vérification Post-Installation

### 1. Vérifier PostgreSQL:
```bash
sudo systemctl status postgresql
```

### 2. Vérifier la base:
```bash
psql -U postgres -d i2sn_school -c "\dt"
```

### 3. Tester PHP:
```bash
php test_connection.php
```

### 4. Tester dans le navigateur:
```bash
php -S localhost:8000
# Ouvrir: http://localhost:8000/test_connection.php
```

---

## 📝 Prochaines Étapes

1. ✅ Base de données créée
2. ⚠️ Mettre à jour `config.php` avec vos identifiants
3. ⚠️ Tester avec `test_connection.php`
4. ⚠️ Mettre à jour tous vos fichiers PHP pour utiliser PostgreSQL
5. ⚠️ Réinitialiser les mots de passe des utilisateurs
6. ⚠️ Configurer les sauvegardes automatiques

---

## 🔐 Sécurité

### Avant mise en production:
- [ ] Changer tous les mots de passe
- [ ] Créer un utilisateur PostgreSQL dédié (pas postgres)
- [ ] Configurer pg_hba.conf correctement
- [ ] Désactiver display_errors dans config.php
- [ ] Activer les logs d'erreurs
- [ ] Configurer SSL pour PostgreSQL
- [ ] Mettre en place des sauvegardes régulières

---

## 💾 Sauvegardes

### Sauvegarde complète:
```bash
pg_dump -U postgres i2sn_school > backup_$(date +%Y%m%d).sql
```

### Sauvegarde compressée:
```bash
pg_dump -U postgres i2sn_school | gzip > backup_$(date +%Y%m%d).sql.gz
```

### Restauration:
```bash
psql -U postgres -d i2sn_school < backup.sql
```

---

## 🆘 Support et Dépannage

### Problèmes courants:

**1. PostgreSQL ne démarre pas:**
```bash
sudo systemctl restart postgresql
sudo journalctl -u postgresql -n 50
```

**2. Erreur d'authentification:**
```bash
sudo nano /etc/postgresql/*/main/pg_hba.conf
# Changer "peer" en "trust" pour local
sudo systemctl restart postgresql
```

**3. Port déjà utilisé:**
```bash
sudo netstat -tlnp | grep 5432
```

**4. Extension PHP manquante:**
```bash
sudo apt-get install php-pgsql
sudo systemctl restart apache2  # ou nginx/php-fpm
```

---

## 📞 Contacts

Pour toute question:
- Administrateur: papaahmadmbow@gmail.com
- Documentation: README_DATABASE.md
- Guide rapide: QUICKSTART.md

---

**Créé le:** 8 octobre 2025
**Version:** 1.0
**Système:** I2SN School Management System
