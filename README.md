# 🎓 I2SN School Management System

Système de gestion scolaire pour l'Institut d'Informatique et Sciences du Numérique (I2SN).

## 📋 Fonctionnalités

### 👨‍💼 Dashboard Administrateur
- Gestion des filières, niveaux, matières
- Gestion des professeurs et secrétaires
- Suppression sécurisée avec vérification des dépendances
- Interface ultra-moderne avec mode sombre/clair

### 👩‍💼 Dashboard Secrétaire
- Gestion des étudiants (CRUD complet)
- Génération de bulletins de notes avec prévisualisation
- Gestion des annonces
- Gestion des emplois du temps
- Export PDF des bulletins
- Interface moderne avec filtres dynamiques

### 👨‍🏫 Dashboard Professeur
- Consultation des emplois du temps personnalisés
- Gestion des notes des étudiants
- Vue par matière et par niveau

### 🎓 Espace Étudiant
- Consultation des notes personnelles
- Accès aux emplois du temps
- Téléchargement de bulletins
- Consultation des annonces

## 🚀 Technologies

- **Backend**: PHP 8.3+
- **Base de données**: PostgreSQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Icônes**: Font Awesome 6.5
- **Design**: Modern UI avec animations CSS

## 📦 Installation

1. **Cloner le dépôt**
   ```bash
   git clone https://github.com/AhmadMbow/I2SN.com.git
   cd I2SN.com
   ```

2. **Configurer la base de données**
   - Créer une base PostgreSQL nommée `i2sn_school`
   - Importer le schéma : `psql -U votre_user -d i2sn_school -f create_database.sql`

3. **Configurer les accès**
   - Copier `config.php.example` vers `config.php`
   - Modifier les paramètres de connexion à la base de données

4. **Lancer le serveur**
   ```bash
   php -S localhost:8000
   ```

5. **Accéder à l'application**
   - Ouvrir http://localhost:8000

## 🔐 Comptes par défaut

- **Admin**: `admin` / (voir base de données)
- **Secrétaire**: Créé par l'admin
- **Professeur**: Créé par l'admin
- **Étudiant**: Créé par le secrétaire

## 📁 Structure du projet

```
I2SN_SCHOOL/
├── admin_dashboard.php          # Dashboard administrateur
├── secretary_dashboard.php      # Dashboard secrétaire
├── teacher_dashboard.php        # Dashboard professeur
├── Etudiants.php               # Espace étudiant
├── config.php                  # Configuration (non versionné)
├── get_bulletin_data.php       # API bulletins (AJAX)
├── generer_bulletin_pdf.php    # Génération PDF
├── *.css                       # Styles modernes
├── create_database.sql         # Schéma de base de données
└── README.md                   # Documentation
```

## 🎨 Fonctionnalités remarquables

### Génération de bulletins
- Prévisualisation en modal sans redirection
- Filtres dynamiques par filière/niveau/semestre
- Export PDF professionnel
- Impression directe

### Gestion sécurisée
- Vérification des dépendances avant suppression
- Messages d'erreur explicites
- Protection contre les suppressions en cascade

### Interface moderne
- Design responsive (mobile-first)
- Mode sombre/clair
- Animations fluides
- Filtres en temps réel

## 🤝 Contribution

Les contributions sont les bienvenues ! N'hésitez pas à :
1. Fork le projet
2. Créer une branche (`git checkout -b feature/amelioration`)
3. Commit vos changements (`git commit -m 'Ajout fonctionnalité'`)
4. Push vers la branche (`git push origin feature/amelioration`)
5. Ouvrir une Pull Request

## 📝 License

Ce projet est sous licence MIT.

## 👨‍💻 Auteur

**Ahmad Mbow**
- GitHub: [@AhmadMbow](https://github.com/AhmadMbow)

## 🙏 Remerciements

Merci à tous les contributeurs et utilisateurs du système I2SN !

---

*Développé avec ❤️ pour l'Institut I2SN*
