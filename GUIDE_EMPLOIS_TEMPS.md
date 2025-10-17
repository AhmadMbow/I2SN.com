# 🎓 Guide d'Installation et d'Utilisation - Emplois du Temps I2SN

## 📋 Table des Matières
1. [Installation de la Base de Données](#installation-de-la-base-de-données)
2. [Fonctionnalités pour la Secrétaire](#fonctionnalités-pour-la-secrétaire)
3. [Fonctionnalités pour les Professeurs](#fonctionnalités-pour-les-professeurs)
4. [Résolution des Problèmes](#résolution-des-problèmes)

---

## 🗄️ Installation de la Base de Données

### Étape 1 : Exécuter le Script SQL

Vous devez d'abord créer les nouvelles tables dans votre base de données PostgreSQL.

**Option A : Via psql (Terminal)**
```bash
cd /home/ahmadmbow/I2SN_SCHOOL
psql -U postgres -d i2sn_school -f setup_emplois_creneaux.sql
```

**Option B : Via pgAdmin**
1. Ouvrir pgAdmin
2. Se connecter à votre base de données `i2sn_school`
3. Ouvrir l'onglet "Query Tool" (Outil de Requête)
4. Copier le contenu du fichier `setup_emplois_creneaux.sql`
5. Cliquer sur "Execute" (F5)

**Option C : Via phpPgAdmin**
1. Accéder à phpPgAdmin
2. Sélectionner la base de données `i2sn_school`
3. Cliquer sur "SQL"
4. Coller le contenu du fichier
5. Cliquer sur "Execute"

### Étape 2 : Vérifier l'Installation

Exécutez cette requête pour vérifier que les tables ont été créées :

```sql
SELECT table_name 
FROM information_schema.tables 
WHERE table_schema = 'public' 
AND table_name IN ('emplois_creneaux', 'creneaux_horaires');
```

Vous devriez voir 2 lignes : `emplois_creneaux` et `creneaux_horaires`.

---

## 👩‍💼 Fonctionnalités pour la Secrétaire

### Accès au Dashboard

1. Se connecter avec un compte secrétaire
2. Cliquer sur "Emplois du Temps" dans le menu latéral

### Vue d'Ensemble

Le dashboard propose :
- ✅ **Calendrier hebdomadaire** visuel avec tous les créneaux
- ✅ **Liste détaillée** de tous les cours
- ✅ **Filtres avancés** par filière, niveau, semestre et jour
- ✅ **Recherche rapide** dans la liste

### Ajouter un Créneau

1. Cliquer sur le bouton **"+ Ajouter un créneau"** en haut à droite
2. Remplir le formulaire :
   - **Filière*** : Sélectionner la filière (ex: Informatique)
   - **Niveau*** : Sélectionner le niveau (ex: L1, L2, L3)
   - **Semestre*** : Choisir le semestre concerné
   - **Jour*** : Choisir le jour de la semaine
   - **Heure début*** : Format HH:MM (ex: 08:00)
   - **Heure fin*** : Format HH:MM (ex: 10:00)
   - **Matière*** : Sélectionner la matière enseignée
   - **Professeur** : IMPORTANT - Choisir le professeur assigné
   - **Salle*** : Numéro/nom de la salle (ex: Salle A101)
   - **Type de cours*** : Cours / TD / TP / Examen / Contrôle
   - **Couleur*** : Choisir une couleur pour le calendrier
3. Cliquer sur **"Ajouter"**

⚠️ **Attention** : Le système détecte automatiquement les conflits d'horaire !

### Modifier un Créneau

**Méthode 1 : Depuis le calendrier**
- Cliquer directement sur un créneau dans le calendrier

**Méthode 2 : Depuis la liste**
- Cliquer sur l'icône 📝 (crayon) dans la colonne "Actions"

Modifier les informations nécessaires et cliquer sur **"Enregistrer"**.

### Supprimer un Créneau

1. Dans la liste détaillée, cliquer sur l'icône 🗑️ (corbeille)
2. Confirmer la suppression

### Filtrer les Créneaux

Utilisez les 4 filtres en haut de la page :
- **Filière** : Afficher uniquement une filière
- **Niveau** : Filtrer par niveau
- **Semestre** : Filtrer par semestre
- **Jour** : Voir un jour spécifique

Les filtres se combinent et mettent à jour :
- ✅ Le calendrier hebdomadaire
- ✅ La liste détaillée

### Recherche Rapide

Dans la barre de recherche de la liste :
- Tapez n'importe quel mot (matière, professeur, salle, jour...)
- La liste se filtre en temps réel

---

## 👨‍🏫 Fonctionnalités pour les Professeurs

### Accès à l'Emploi du Temps

1. Se connecter avec un compte professeur
2. Cliquer sur "Emploi du Temps" dans le menu latéral

### Vue Automatique

Le professeur voit **AUTOMATIQUEMENT** tous les cours qui lui sont assignés par la secrétaire.

**Aucune action n'est requise** - dès qu'un créneau est créé avec son nom, il apparaît instantanément dans son emploi du temps.

### Statistiques Personnelles

Le professeur voit en un coup d'œil :
- 🕒 **Charge hebdomadaire** : Total des heures de cours
- 📅 **Jours de cours** : Nombre de jours où il enseigne
- 📚 **Matières enseignées** : Nombre de matières différentes
- 📊 **Moyenne par jour** : Charge moyenne quotidienne

### Calendrier Hebdomadaire

Un calendrier visuel affiche :
- Tous les jours de la semaine
- Les horaires de chaque cours
- Les informations détaillées :
  - Nom de la matière
  - Filière et niveau
  - Salle
  - Type de cours (Cours/TD/TP)
  - Semestre

### Cours en Direct

- 🟢 Les cours **en cours actuellement** sont mis en surbrillance
- Un indicateur "En cours" apparaît automatiquement
- Le jour actuel est clairement marqué

### Liste Détaillée par Jour

Une timeline montre tous les cours jour par jour avec :
- Horaires précis
- Informations complètes
- Badges colorés pour une lecture rapide

### Légende des Couleurs

Une légende en bas affiche toutes les matières avec leur couleur respective.

### Fonctionnalités Futures (Prochainement)

- 🖨️ **Imprimer** l'emploi du temps
- 📥 **Exporter** en PDF
- 📧 **Recevoir des notifications** pour les changements

---

## 🔧 Résolution des Problèmes

### Problème : Les créneaux ne s'affichent pas

**Solutions :**

1. **Vérifier que les tables existent**
   ```sql
   \dt emplois_creneaux
   ```

2. **Vérifier les données**
   ```sql
   SELECT COUNT(*) FROM emplois_creneaux;
   ```

3. **Vider le cache du navigateur**
   - Chrome/Edge : Ctrl + Shift + Delete
   - Firefox : Ctrl + Shift + Delete
   - Safari : Cmd + Option + E

### Problème : Erreur "Table emplois_creneaux does not exist"

**Solution :**
- Vous n'avez pas exécuté le script SQL
- Retournez à [Étape 1](#étape-1--exécuter-le-script-sql)

### Problème : Conflit d'horaire

**Explication :**
Le système bloque automatiquement l'ajout de créneaux qui se chevauchent pour :
- La même filière
- Le même niveau
- Le même semestre
- Le même jour
- Des horaires qui se croisent

**Solution :**
- Vérifier les horaires existants
- Modifier l'heure de début/fin
- Ou supprimer le créneau existant

### Problème : Le professeur ne voit pas ses cours

**Vérifications :**

1. **Le professeur est-il bien assigné ?**
   - Aller dans le dashboard secrétaire
   - Vérifier que le nom du professeur apparaît dans la liste
   - Si "Non assigné", modifier le créneau et sélectionner le professeur

2. **Le professeur a-t-il le bon rôle ?**
   ```sql
   SELECT role FROM users WHERE id = [ID_DU_PROFESSEUR];
   ```
   - Le rôle doit être `'teacher'`

3. **Vérifier la requête**
   ```sql
   SELECT * FROM emplois_creneaux 
   WHERE professeur_id = [ID_DU_PROFESSEUR];
   ```

### Problème : Le calendrier est vide

**Causes possibles :**

1. **Aucun créneau créé**
   - Solution : Ajouter des créneaux via le dashboard secrétaire

2. **Filtres actifs**
   - Solution : Réinitialiser tous les filtres (sélectionner "Tous")

3. **JavaScript désactivé**
   - Solution : Activer JavaScript dans le navigateur

### Problème : Erreur lors de l'ajout d'un créneau

**Vérifications :**

1. **Tous les champs obligatoires sont-ils remplis ?**
   - Les champs avec * sont requis

2. **Format de l'heure correct ?**
   - Doit être HH:MM (ex: 08:00, 14:30)

3. **Le professeur existe-t-il ?**
   ```sql
   SELECT id, nom, prenom FROM users WHERE role = 'teacher';
   ```

---

## 📞 Support

Pour toute question ou problème :

1. **Consulter les logs PHP**
   ```bash
   tail -f /var/log/apache2/error.log
   # ou
   tail -f /var/log/nginx/error.log
   ```

2. **Vérifier la console du navigateur**
   - Chrome : F12 > Console
   - Firefox : F12 > Console

3. **Vérifier les requêtes SQL**
   - Activer le mode debug dans config.php
   ```php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

---

## ✅ Checklist de Vérification

Avant de signaler un problème, vérifier :

- [ ] Le script SQL a été exécuté avec succès
- [ ] Les tables `emplois_creneaux` et `creneaux_horaires` existent
- [ ] Le cache du navigateur a été vidé
- [ ] JavaScript est activé
- [ ] Les professeurs ont le rôle 'teacher'
- [ ] Les créneaux ont bien un professeur assigné
- [ ] Les horaires ne se chevauchent pas
- [ ] Tous les champs obligatoires sont remplis

---

## 🚀 Prochaines Améliorations

Fonctionnalités prévues :
- Export PDF de l'emploi du temps
- Impression optimisée
- Notifications par email des changements
- Synchronisation avec Google Calendar
- Application mobile
- Vue mensuelle
- Gestion des absences
- Remplacement de professeurs

---

**Version :** 2.0  
**Date :** 11 Janvier 2025  
**Auteur :** Équipe Dev I2SN School
