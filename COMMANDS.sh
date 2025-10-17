#!/bin/bash

# ============================================
#  COMMANDES RAPIDES - I2SN School Database
# ============================================

cat << 'EOF'

╔════════════════════════════════════════════════════════════════╗
║                                                                ║
║         BASE DE DONNÉES I2SN SCHOOL - POSTGRESQL              ║
║                    Guide de Référence                          ║
║                                                                ║
╚════════════════════════════════════════════════════════════════╝

📦 FICHIERS CRÉÉS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

✅ create_database.sql      → Script SQL principal
✅ setup_database.sh         → Installation automatique
✅ config.php                → Configuration PHP + PDO
✅ test_connection.php       → Page de test
✅ README_DATABASE.md        → Documentation complète
✅ QUICKSTART.md             → Guide de démarrage rapide
✅ FICHIERS_README.md        → Résumé des fichiers
✅ MIGRATION_GUIDE.md        → Guide MySQL → PostgreSQL
✅ COMMANDS.sh               → Ce fichier


🚀 INSTALLATION (3 ÉTAPES)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

1️⃣  Installer PostgreSQL:
   sudo apt-get update
   sudo apt-get install postgresql postgresql-contrib

2️⃣  Créer la base de données:
   ./setup_database.sh

3️⃣  Tester:
   php test_connection.php


⚡ COMMANDES RAPIDES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

# Démarrer/Arrêter PostgreSQL
sudo systemctl start postgresql
sudo systemctl stop postgresql
sudo systemctl restart postgresql
sudo systemctl status postgresql

# Se connecter à PostgreSQL
psql -U postgres -d i2sn_school

# Lister les bases de données
psql -U postgres -l

# Créer la base manuellement
sudo -u postgres psql -c "CREATE DATABASE i2sn_school;"

# Importer le dump
psql -U postgres -d i2sn_school -f create_database.sql

# Sauvegarder la base
pg_dump -U postgres i2sn_school > backup_$(date +%Y%m%d).sql

# Sauvegarder compressé
pg_dump -U postgres i2sn_school | gzip > backup_$(date +%Y%m%d).sql.gz

# Restaurer
psql -U postgres -d i2sn_school < backup.sql


📊 REQUÊTES UTILES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

-- Lister les tables
\dt

-- Voir la structure d'une table
\d users

-- Compter les utilisateurs
SELECT COUNT(*) FROM users;

-- Voir tous les étudiants
SELECT u.nom, u.prenom, f.nom as filiere, n.code as niveau 
FROM etudiants e 
JOIN users u ON e.user_id = u.id 
JOIN filieres f ON e.filiere_id = f.id 
JOIN niveaux n ON e.niveau_id = n.id;

-- Statistiques
SELECT role, COUNT(*) 
FROM users 
GROUP BY role;

-- Voir les tables avec leurs tailles
SELECT 
    schemaname,
    tablename,
    pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) AS size
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC;


🧪 TESTS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

# Test connexion en ligne de commande
psql -U postgres -d i2sn_school -c "SELECT COUNT(*) FROM users;"

# Test PHP (ligne de commande)
php -r "require 'config.php'; echo 'OK';"

# Test PHP (navigateur)
php -S localhost:8000
# Puis ouvrir: http://localhost:8000/test_connection.php

# Vérifier les extensions PHP
php -m | grep pdo_pgsql

# Installer extension si manquante
sudo apt-get install php-pgsql


🔧 CONFIGURATION
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Fichiers de configuration PostgreSQL:
- /etc/postgresql/*/main/postgresql.conf
- /etc/postgresql/*/main/pg_hba.conf

Éditer config.php:
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');


🛠️ DÉPANNAGE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

# PostgreSQL ne démarre pas
sudo systemctl restart postgresql
sudo journalctl -u postgresql -n 50

# Erreur d'authentification
sudo nano /etc/postgresql/*/main/pg_hba.conf
# Changer "peer" en "trust" pour local
sudo systemctl restart postgresql

# Voir les logs PostgreSQL
sudo tail -f /var/log/postgresql/postgresql-*-main.log

# Vérifier le port
sudo netstat -tlnp | grep 5432

# Recréer la base
sudo -u postgres psql -c "DROP DATABASE i2sn_school;"
sudo -u postgres psql -c "CREATE DATABASE i2sn_school;"
psql -U postgres -d i2sn_school -f create_database.sql


📊 STRUCTURE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

13 Tables:
├── users (utilisateurs)
├── etudiants (étudiants)
├── filieres (3: Informatique, MPCI, PC)
├── niveaux (5: L1, L2, L3, M1, M2)
├── semestres (2)
├── matieres (matières)
├── annonces (annonces)
├── emplois (emplois du temps)
├── messages (messages)
├── notes (notes)
├── presences (présences)
├── prof_matieres (profs-matières)
└── matiere_filiere_niveau (liaison)

1 Type ENUM:
└── statut_presence ('present', 'absent')


📝 DONNÉES INITIALES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Utilisateurs: 12
├── Administrateurs: 1
├── Secrétaires: 2
├── Professeurs: 3
└── Étudiants: 6

Données:
├── Filières: 3
├── Niveaux: 5
├── Matières: 2
├── Annonces: 3
├── Messages: 4
└── Notes et présences


🔐 UTILISATEURS PAR DÉFAUT
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Admin:       ahmadmbow
Secrétaire:  secretaire
Professeurs: Babacar, MoustaphaDieng, MODOU
Étudiants:   lamine, malang, Astou DIENG, etc.

⚠️  Mots de passe hashés - à réinitialiser


📖 DOCUMENTATION
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

README_DATABASE.md    → Documentation complète
QUICKSTART.md         → Démarrage rapide
MIGRATION_GUIDE.md    → Guide de migration MySQL→PostgreSQL
FICHIERS_README.md    → Résumé des fichiers


💾 SAUVEGARDES AUTOMATIQUES
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Créer un cron pour sauvegardes quotidiennes:

crontab -e

# Ajouter:
0 2 * * * pg_dump -U postgres i2sn_school | gzip > /backup/i2sn_$(date +\%Y\%m\%d).sql.gz


✅ CHECKLIST POST-INSTALLATION
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

□ PostgreSQL installé et démarré
□ Base de données créée
□ Tables créées
□ Données importées
□ config.php configuré
□ test_connection.php fonctionne
□ Extensions PHP installées (pdo_pgsql)
□ Fichiers PHP migrés
□ Sauvegardes configurées
□ Sécurité vérifiée


📞 SUPPORT
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

Email: papaahmadmbow@gmail.com
Docs:  README_DATABASE.md


━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
Date: 8 octobre 2025 | Version: 1.0 | I2SN School
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

EOF
