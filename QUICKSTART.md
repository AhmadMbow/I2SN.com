# 🚀 Guide de Démarrage Rapide - Base de Données I2SN School

## Installation en 3 étapes simples

### Étape 1: Vérifier PostgreSQL
```bash
# Vérifier si PostgreSQL est installé
psql --version

# Si pas installé, installer:
sudo apt-get update
sudo apt-get install postgresql postgresql-contrib

# Démarrer PostgreSQL
sudo systemctl start postgresql
```

### Étape 2: Créer la base de données
```bash
# Méthode automatique (RECOMMANDÉ)
cd /home/ahmadmbow/I2SN_SCHOOL
./setup_database.sh
```

**OU en manuel:**
```bash
# Se connecter à PostgreSQL
sudo -u postgres psql

# Dans psql:
CREATE DATABASE i2sn_school;
\c i2sn_school
\i /home/ahmadmbow/I2SN_SCHOOL/create_database.sql
\q
```

### Étape 3: Configurer PHP
Éditez le fichier `config.php` et mettez à jour:
```php
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
```

## ✅ Vérification

Testez la connexion:
```bash
php -r "require 'config.php'; echo 'Connexion OK!';"
```

## 📊 Données de Test

La base contient:
- ✓ 12 utilisateurs (admin, profs, étudiants, secrétaires)
- ✓ 3 filières (Informatique, MPCI, PC)
- ✓ 5 niveaux (L1, L2, L3, M1, M2)
- ✓ 2 matières
- ✓ Emplois du temps
- ✓ Notes et présences

## 🔑 Connexion Test

**Administrateur:**
- Username: `ahmadmbow`
- (Mot de passe hashé - à réinitialiser)

**Secrétaire:**
- Username: `secretaire`
- (Mot de passe hashé - à réinitialiser)

## 📝 Commandes Utiles

```bash
# Se connecter
psql -U postgres -d i2sn_school

# Lister les tables
\dt

# Voir les utilisateurs
SELECT id, nom, prenom, email, role FROM users;

# Backup
pg_dump -U postgres i2sn_school > backup.sql

# Restaurer
psql -U postgres -d i2sn_school < backup.sql
```

## ❓ Problèmes Courants

**"psql: command not found"**
```bash
sudo apt-get install postgresql-client
```

**"FATAL: Peer authentication failed"**
```bash
# Éditez pg_hba.conf
sudo nano /etc/postgresql/*/main/pg_hba.conf
# Changez "peer" en "trust" pour local
sudo systemctl restart postgresql
```

**"database already exists"**
```bash
# Supprimer l'ancienne base
sudo -u postgres psql -c "DROP DATABASE i2sn_school;"
# Puis réexécuter le script
```

## 📞 Aide

Pour plus d'informations, consultez:
- `README_DATABASE.md` - Documentation complète
- `create_database.sql` - Script SQL complet
- `config.php` - Configuration PHP

---
**Version:** 1.0 | **Date:** 8 octobre 2025
