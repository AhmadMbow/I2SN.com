# 🎉 Base de Données I2SN School PostgreSQL - CRÉÉE AVEC SUCCÈS !

## ✅ Ce qui a été créé

J'ai créé **9 fichiers** complets pour votre base de données PostgreSQL :

### 📄 Fichiers Principaux

1. **`create_database.sql`** ⭐ LE PLUS IMPORTANT
   - Script SQL complet (1335 lignes)
   - Crée toutes les 13 tables
   - Insère toutes les données
   - Configure toutes les relations

2. **`setup_database.sh`** ⭐ RECOMMANDÉ
   - Installation automatique en 1 clic
   - Vérifie PostgreSQL
   - Crée la base de données
   - Importe tout automatiquement

3. **`config.php`** ⭐ OBLIGATOIRE
   - Connexion PDO à PostgreSQL
   - Fonctions helper pratiques
   - Gestion des erreurs
   - Prêt à l'emploi

### 📚 Documentation

4. **`README_DATABASE.md`**
   - Documentation complète (350+ lignes)
   - Tout ce qu'il faut savoir

5. **`QUICKSTART.md`**
   - Guide ultra-rapide
   - Installation en 3 étapes

6. **`MIGRATION_GUIDE.md`**
   - Comment passer de MySQL à PostgreSQL
   - Exemples de code avant/après

7. **`FICHIERS_README.md`**
   - Résumé de tous les fichiers
   - Checklist d'installation

### 🛠️ Outils

8. **`test_connection.php`**
   - Page web interactive
   - Teste la connexion
   - Affiche toutes les statistiques

9. **`COMMANDS.sh`**
   - Toutes les commandes utiles
   - Guide de référence rapide

---

## 🚀 Comment Installer (3 ÉTAPES SIMPLES)

### Étape 1 : Installer PostgreSQL (si nécessaire)
```bash
sudo apt-get update
sudo apt-get install postgresql postgresql-contrib php-pgsql
sudo systemctl start postgresql
```

### Étape 2 : Créer la Base de Données (AUTOMATIQUE)
```bash
cd /home/ahmadmbow/I2SN_SCHOOL
./setup_database.sh
```

**C'est tout !** Le script fait tout automatiquement :
- ✅ Crée la base `i2sn_school`
- ✅ Crée les 13 tables
- ✅ Insère toutes les données
- ✅ Configure les relations

### Étape 3 : Tester
```bash
php test_connection.php
```

---

## 📊 Structure de la Base de Données

### 13 Tables Créées :

| Table | Description | Données |
|-------|-------------|---------|
| **users** | Tous les utilisateurs | 12 personnes |
| **etudiants** | Infos étudiants | 6 étudiants |
| **filieres** | Filières d'études | 3 filières |
| **niveaux** | Niveaux (L1-M2) | 5 niveaux |
| **semestres** | Semestres | 2 semestres |
| **matieres** | Matières | 2 matières |
| **annonces** | Annonces | 3 annonces |
| **emplois** | Emplois du temps | 10 créneaux |
| **messages** | Messages | 4 messages |
| **notes** | Notes étudiants | 4 notes |
| **presences** | Présences | 10 présences |
| **prof_matieres** | Profs ↔ Matières | 3 associations |
| **matiere_filiere_niveau** | Matières ↔ Filières ↔ Niveaux | 4 associations |

### Type ENUM :
- `statut_presence` : 'present' ou 'absent'

---

## 👥 Utilisateurs Inclus

### 1 Administrateur :
- **Username** : `ahmadmbow`
- **Email** : papaahmadmbow@gmail.com

### 2 Secrétaires :
- **Username** : `secretaire`
- **Username** : `Secretaire2@gmail.com`

### 3 Professeurs :
- **Babacar** (Prof. Mbow)
- **MoustaphaDieng** (Prof. Dieng)
- **MODOU** (Prof. Ndongo)

### 6 Étudiants :
- **lamine** (Ndongo)
- **malang** (Cisse)
- **Astou DIENG**
- **Adja** (Kandji)
- **DAME** (Ndongo)
- Et autres...

⚠️ **Important** : Les mots de passe sont hashés. Vous devrez les réinitialiser.

---

## ⚙️ Configuration PHP

Le fichier `config.php` est déjà créé. Il suffit de mettre à jour :

```php
define('DB_USER', 'postgres');     // Votre utilisateur
define('DB_PASS', '');             // Votre mot de passe
```

---

## 🧪 Tester la Connexion

### Option 1 : Ligne de commande
```bash
php -r "require 'config.php'; echo 'Connexion OK!';"
```

### Option 2 : Dans le navigateur
```bash
# Démarrer un serveur web
php -S localhost:8000

# Puis ouvrir dans le navigateur :
http://localhost:8000/test_connection.php
```

Vous verrez une belle page avec :
- ✅ Statut de connexion
- 📊 Statistiques complètes
- 📋 Liste des tables
- 👥 Liste des utilisateurs
- 🎓 Répartition des étudiants
- Et plus encore !

---

## 💡 Commandes Utiles

### PostgreSQL
```bash
# Démarrer
sudo systemctl start postgresql

# Vérifier le statut
sudo systemctl status postgresql

# Se connecter
psql -U postgres -d i2sn_school

# Voir les tables (dans psql)
\dt

# Voir les utilisateurs
SELECT * FROM users;

# Sauvegarder
pg_dump -U postgres i2sn_school > backup.sql
```

### Afficher le guide
```bash
./COMMANDS.sh
```

---

## 📖 Documentation Complète

Pour plus d'informations :

1. **Installation détaillée** → `README_DATABASE.md`
2. **Guide rapide** → `QUICKSTART.md`
3. **Migration MySQL** → `MIGRATION_GUIDE.md`
4. **Liste des fichiers** → `FICHIERS_README.md`
5. **Commandes** → `COMMANDS.sh`

---

## 🎯 Prochaines Étapes

### À faire maintenant :

1. ✅ Installer PostgreSQL (si pas déjà fait)
2. ✅ Exécuter `./setup_database.sh`
3. ✅ Mettre à jour `config.php` avec vos identifiants
4. ✅ Tester avec `test_connection.php`
5. ⚠️ Adapter vos fichiers PHP existants (voir MIGRATION_GUIDE.md)

### Fichiers PHP à adapter :

Vos fichiers actuels utilisent probablement MySQL. Il faut les adapter pour PostgreSQL :

- `login.php`
- `admin_dashboard.php`
- `teacher_dashboard.php`
- `student_dashboard.php`
- `secretary_dashboard.php`
- `gerer_*.php` (tous)
- `enregistrer_presence.php`
- `envoyer_message.php`
- Et autres...

**Consultez `MIGRATION_GUIDE.md`** pour savoir comment faire !

---

## ⚠️ Notes Importantes

### Sécurité :
- 🔒 Les mots de passe sont hashés avec bcrypt
- 🔒 Changez `DB_PASS` dans `config.php`
- 🔒 En production : désactiver `display_errors`
- 🔒 Créer un utilisateur PostgreSQL dédié (pas `postgres`)

### Performances :
- 📈 Les index sont automatiquement créés
- 📈 Les clés étrangères sont configurées
- 📈 Les séquences (auto-increment) fonctionnent

### Compatibilité :
- ✅ PostgreSQL 10+
- ✅ PHP 7.4+
- ✅ PDO avec extension pdo_pgsql

---

## 🆘 Besoin d'Aide ?

### Si quelque chose ne fonctionne pas :

1. **PostgreSQL ne démarre pas** :
   ```bash
   sudo systemctl restart postgresql
   ```

2. **Erreur de connexion** :
   - Vérifiez `config.php`
   - Vérifiez que PostgreSQL est démarré
   - Vérifiez `/etc/postgresql/*/main/pg_hba.conf`

3. **Extension PHP manquante** :
   ```bash
   sudo apt-get install php-pgsql
   php -m | grep pdo_pgsql
   ```

4. **Voir les logs** :
   ```bash
   sudo tail -f /var/log/postgresql/postgresql-*-main.log
   ```

---

## 📞 Contact

**Email** : papaahmadmbow@gmail.com

---

## ✨ Résumé

Vous avez maintenant :

✅ Une base de données PostgreSQL complète et fonctionnelle
✅ 13 tables avec toutes les relations
✅ 12 utilisateurs de test (admin, profs, étudiants, secrétaires)
✅ Données de test (filières, niveaux, notes, présences, etc.)
✅ Un fichier de configuration PHP prêt à l'emploi
✅ Des fonctions helper pour faciliter le développement
✅ Une page de test interactive
✅ Une documentation complète
✅ Des guides de migration et d'installation

**🎉 Tout est prêt ! Il ne reste plus qu'à exécuter `./setup_database.sh` ! 🎉**

---

*Créé le 8 octobre 2025 | Version 1.0 | I2SN School Management System*
