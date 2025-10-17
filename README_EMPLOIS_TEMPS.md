# 🎓 Système de Gestion des Emplois du Temps - I2SN School

![Version](https://img.shields.io/badge/version-2.0-blue.svg)
![Status](https://img.shields.io/badge/status-ready-green.svg)
![PHP](https://img.shields.io/badge/PHP-7.4+-purple.svg)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-12+-blue.svg)

## 📋 Vue d'Ensemble

Système complet de gestion des emplois du temps pour l'école I2SN avec :
- ✅ Interface moderne et intuitive
- ✅ CRUD complet pour la secrétaire
- ✅ Visibilité automatique pour les professeurs
- ✅ Détection des conflits d'horaire
- ✅ Calendrier hebdomadaire interactif
- ✅ Filtres et recherche avancés

## 🚀 Installation Rapide (3 minutes)

### 1. Base de Données
```bash
cd /home/ahmadmbow/I2SN_SCHOOL
psql -U postgres -d i2sn_school -f setup_emplois_creneaux.sql
```

### 2. Vérification
```bash
./test_installation_emplois.sh
```

### 3. Test
1. Connexion secrétaire > Emplois du Temps > + Ajouter
2. Connexion professeur > Emploi du Temps > ✅ Cours visible !

## 📚 Documentation

| Document | Description | Pages |
|----------|-------------|-------|
| [RESUME_FINAL_EMPLOIS.md](RESUME_FINAL_EMPLOIS.md) | Vue d'ensemble et quick start | 8 |
| [GUIDE_EMPLOIS_TEMPS.md](GUIDE_EMPLOIS_TEMPS.md) | Guide complet d'utilisation | 10 |
| [AMELIORATION_EMPLOIS_TEMPS.md](AMELIORATION_EMPLOIS_TEMPS.md) | Documentation technique détaillée | 15 |

## 🎯 Fonctionnalités

### Pour la Secrétaire 👩‍💼
- ✅ Créer des créneaux avec tous les détails
- ✅ Modifier les créneaux existants
- ✅ Supprimer des créneaux
- ✅ Assigner des professeurs aux cours
- ✅ Voir le calendrier complet de l'école
- ✅ Filtrer par filière, niveau, semestre, jour
- ✅ Rechercher rapidement un créneau

### Pour le Professeur 👨‍🏫
- ✅ Voir automatiquement TOUS ses cours
- ✅ Calendrier hebdomadaire personnalisé
- ✅ Statistiques (heures, jours, matières)
- ✅ Détection du cours en cours (temps réel)
- ✅ Timeline chronologique par jour
- ✅ Légende des couleurs par matière

## 🗂️ Structure du Projet

```
I2SN_SCHOOL/
├── setup_emplois_creneaux.sql          # Script d'installation DB
├── test_installation_emplois.sh         # Script de test automatique
├── secretary_dashboard.php              # Dashboard secrétaire (modifié)
├── secretary_dashboard.css              # Styles secrétaire (modifié)
├── teacher_dashboard.php                # Dashboard professeur (modifié)
├── teacher_dashboard.css                # Styles professeur (modifié)
├── RESUME_FINAL_EMPLOIS.md             # Résumé rapide
├── GUIDE_EMPLOIS_TEMPS.md              # Guide utilisateur
├── AMELIORATION_EMPLOIS_TEMPS.md       # Doc technique
└── README_EMPLOIS_TEMPS.md             # Ce fichier
```

## 🗄️ Base de Données

### Nouvelles Tables

**emplois_creneaux**
```sql
- id (SERIAL PRIMARY KEY)
- filiere_id (INTEGER FK)
- niveau_id (INTEGER FK)
- semestre_id (INTEGER FK)
- jour (VARCHAR - Lundi, Mardi, etc.)
- heure_debut (TIME)
- heure_fin (TIME)
- matiere_id (INTEGER FK)
- professeur_id (INTEGER FK) <- CLÉ: Lien automatique avec le prof
- salle (VARCHAR)
- type_cours (VARCHAR - Cours, TD, TP, Examen, Contrôle)
- couleur (VARCHAR - Code hex)
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

**creneaux_horaires**
```sql
- id (SERIAL PRIMARY KEY)
- nom (VARCHAR)
- heure_debut (TIME)
- heure_fin (TIME)
- ordre (INTEGER)
- actif (BOOLEAN)
```

### Vues & Fonctions

- **vue_emplois_complets** : Vue pré-jointe avec toutes les infos
- **get_emploi_professeur(prof_id)** : Récupère l'emploi d'un prof
- **update_emplois_creneaux_updated_at()** : Trigger updated_at

### Indexes (Performance)

```sql
CREATE INDEX idx_emplois_creneaux_filiere ON emplois_creneaux(filiere_id);
CREATE INDEX idx_emplois_creneaux_niveau ON emplois_creneaux(niveau_id);
CREATE INDEX idx_emplois_creneaux_jour ON emplois_creneaux(jour);
CREATE INDEX idx_emplois_creneaux_professeur ON emplois_creneaux(professeur_id);
CREATE INDEX idx_emplois_creneaux_matiere ON emplois_creneaux(matiere_id);
CREATE INDEX idx_emplois_creneaux_semestre ON emplois_creneaux(semestre_id);
```

## 🎨 Interface Utilisateur

### Design
- **Couleurs** : Palette cohérente avec dégradés
- **Animations** : Transitions fluides, hover effects, pulse
- **Typographie** : Poppins (Google Fonts)
- **Icônes** : Font Awesome 6.4.0
- **Responsive** : Desktop, Tablette, Mobile

### Composants
- **Calendrier** : Grille 7 colonnes (horaires + 6 jours)
- **Modals** : Formulaires modernes en 2 colonnes
- **Filtres** : 4 selects (filière, niveau, semestre, jour)
- **Liste** : Tableau détaillé avec recherche
- **Timeline** : Chronologie par jour (professeur)
- **Badges** : Colorés pour info rapide
- **Stats** : 4 cartes (heures, jours, matières, moyenne)

## 💻 Technologies

### Backend
- **PHP 7.4+** - Langage serveur
- **PostgreSQL 12+** - Base de données
- **PDO** - Abstraction DB
- **Sessions** - Authentification

### Frontend
- **HTML5** - Structure sémantique
- **CSS3** - Grid, Flexbox, Variables, Animations
- **JavaScript ES6** - Interactivité
- **Font Awesome 6.4.0** - Icônes
- **Google Fonts (Poppins)** - Typographie

## 🔒 Sécurité

- ✅ **SQL Injection** : Prepared statements PDO
- ✅ **XSS** : htmlspecialchars() sur toutes les sorties
- ✅ **Validation** : Tous les champs validés côté serveur
- ✅ **Autorisation** : Vérification des rôles (secrétaire/professeur)
- ✅ **Transactions** : Rollback en cas d'erreur
- ✅ **Conflits** : Détection automatique des chevauchements

## 🧪 Tests

### Checklist Fonctionnelle
- [ ] Ajout de créneau (secrétaire)
- [ ] Modification de créneau (secrétaire)
- [ ] Suppression de créneau (secrétaire)
- [ ] Visibilité automatique (professeur)
- [ ] Filtres (4 filtres combinables)
- [ ] Recherche en temps réel
- [ ] Détection cours en cours
- [ ] Détection conflits d'horaire
- [ ] Responsive mobile/tablette

### Script de Test
```bash
./test_installation_emplois.sh
```

Ce script vérifie :
- ✅ Connexion PostgreSQL
- ✅ Existence de la base de données
- ✅ Création des tables
- ✅ Indexes
- ✅ Vues
- ✅ Fonctions
- ✅ Données initiales
- ✅ Fichiers PHP

## 🐛 Troubleshooting

### Table emplois_creneaux does not exist
```bash
psql -U postgres -d i2sn_school -f setup_emplois_creneaux.sql
```

### Le professeur ne voit pas ses cours
1. Vérifier qu'un professeur est bien assigné dans le formulaire
2. Vérifier le rôle : `SELECT role FROM users WHERE id = [ID]` doit être `'teacher'`

### Conflit d'horaire
Normal, c'est la protection. Changer l'horaire ou supprimer l'ancien créneau.

### Le calendrier ne s'affiche pas
1. Vider le cache : Ctrl+Shift+Delete
2. Vérifier la console : F12 > Console
3. Vérifier JavaScript activé

**Plus de solutions :** Voir [GUIDE_EMPLOIS_TEMPS.md](GUIDE_EMPLOIS_TEMPS.md)

## 📊 Statistiques

### Lignes de Code
- **PHP** : ~900 lignes
- **JavaScript** : ~400 lignes
- **CSS** : ~540 lignes
- **SQL** : ~150 lignes
- **Total** : ~1990 lignes

### Fonctionnalités
- **4** opérations CRUD
- **6** fonctions JavaScript
- **2** tables DB
- **1** vue
- **2** fonctions SQL
- **6** indexes
- **4** filtres
- **2** modals
- **3** vues (calendrier, liste, timeline)

### Documentation
- **3** fichiers MD
- **33** pages au total
- **~8000** mots

## 🚀 Roadmap

### Court Terme (1-2 semaines)
- [ ] Export PDF des emplois
- [ ] Impression optimisée
- [ ] Notifications par email

### Moyen Terme (1 mois)
- [ ] Vue mensuelle
- [ ] Gestion des salles (disponibilité)
- [ ] Historique des modifications
- [ ] Statistiques avancées

### Long Terme (3-6 mois)
- [ ] Application mobile
- [ ] Synchronisation Google Calendar
- [ ] Gestion des absences
- [ ] Remplacement de professeurs
- [ ] API REST

## 📞 Support

### Logs
```bash
# Apache
tail -f /var/log/apache2/error.log

# Nginx
tail -f /var/log/nginx/error.log

# PostgreSQL
tail -f /var/log/postgresql/postgresql-12-main.log
```

### Debug PHP
```php
// Dans config.php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Debug JavaScript
```
Chrome/Firefox : F12 > Console
```

## 🎓 Utilisation

### Secrétaire - Ajouter un créneau
```
1. Dashboard > Emplois du Temps
2. Cliquer sur "+ Ajouter un créneau"
3. Remplir le formulaire :
   - Filière, Niveau, Semestre
   - Jour, Horaires
   - Matière, Professeur <- IMPORTANT
   - Salle, Type, Couleur
4. Cliquer sur "Ajouter"
5. ✅ Créneau créé et visible !
```

### Professeur - Voir son emploi
```
1. Dashboard > Emploi du Temps
2. ✅ Tous les cours assignés s'affichent automatiquement !
3. Voir les statistiques (heures, jours, matières)
4. Calendrier coloré par matière
5. Timeline chronologique
6. Cours en cours surligné en temps réel
```

## ⚙️ Configuration

### Prérequis
- PHP 7.4+
- PostgreSQL 12+
- Apache/Nginx
- PDO PostgreSQL extension

### Extensions PHP Requises
```
php-pdo
php-pgsql
php-mbstring
php-json
```

### Base de Données
```
Nom: i2sn_school
User: postgres
Encoding: UTF8
```

## 🔐 Permissions

| Rôle | Voir Emplois | Ajouter | Modifier | Supprimer | Assigner Prof |
|------|-------------|---------|----------|-----------|---------------|
| Secrétaire | ✅ Tous | ✅ | ✅ | ✅ | ✅ |
| Professeur | ✅ Siens uniquement | ❌ | ❌ | ❌ | ❌ |
| Admin | ✅ Tous | ✅ | ✅ | ✅ | ✅ |
| Étudiant | ❌ (futur) | ❌ | ❌ | ❌ | ❌ |

## 📝 Changelog

### Version 2.0 (11 Janvier 2025)
- ✅ Nouvelle structure de base de données
- ✅ Interface secrétaire complète
- ✅ Interface professeur automatique
- ✅ Calendrier hebdomadaire moderne
- ✅ Filtres et recherche avancés
- ✅ Détection des conflits
- ✅ Détection cours en cours
- ✅ Documentation complète

### Version 1.0 (Ancienne)
- Table `emplois` avec 4 créneaux fixes
- Pas de gestion professeurs
- Interface basique

## 🙏 Contributeurs

- **Équipe Dev I2SN School**
- **Date:** 11 Janvier 2025
- **Temps de développement:** ~12h

## 📄 Licence

Propriétaire - I2SN School © 2025

## 🎉 Remerciements

Merci d'utiliser ce système ! Pour toute question :
1. Consultez [GUIDE_EMPLOIS_TEMPS.md](GUIDE_EMPLOIS_TEMPS.md)
2. Exécutez `./test_installation_emplois.sh`
3. Vérifiez les logs

---

**Développé avec ❤️ pour I2SN School**

![Emplois du Temps](https://img.shields.io/badge/Emplois%20du%20Temps-Ready%20%E2%9C%85-brightgreen)
