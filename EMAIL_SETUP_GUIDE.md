# 📧 Guide de Configuration du Système d'Envoi d'Emails

## ✅ Configuration Actuelle

### Fichiers Créés:
1. **send_mail_simple.php** - Script d'envoi d'emails (fonction mail() native PHP)
2. **test_contact.html** - Page de test du formulaire
3. **contact.html** - Formulaire de contact principal (déjà mis à jour)

### Destinataire:
- **Email**: papaahmadmbow@gmail.com

---

## 🧪 Comment Tester

### Option 1: Page de Test (Recommandé)
1. Ouvrir dans le navigateur: `http://localhost:8000/test_contact.html`
2. Remplir le formulaire (valeurs pré-remplies pour test rapide)
3. Cliquer sur "Envoyer le Message de Test"
4. Vérifier votre boîte mail **papaahmadmbow@gmail.com**

### Option 2: Page de Contact Réelle
1. Ouvrir: `http://localhost:8000/contact.html`
2. Remplir le formulaire
3. Envoyer

### Option 3: Test en ligne de commande
```bash
curl -X POST http://localhost:8000/send_mail_simple.php \
  -d "name=Test User" \
  -d "email=test@example.com" \
  -d "phone=777123456" \
  -d "subject=Test Message" \
  -d "message=Ceci est un test"
```

---

## ⚠️ Résolution des Problèmes

### Problème 1: Les emails n'arrivent pas
**Solutions:**

1. **Vérifier les logs**
   ```bash
   cd /home/ahmadmbow/I2SN_SCHOOL
   tail -f contact_messages.log
   ```

2. **Vérifier les logs PHP**
   ```bash
   tail -f /var/log/apache2/error.log
   # ou
   tail -f /var/log/php8.3-fpm.log
   ```

3. **Vérifier le dossier spam** de papaahmadmbow@gmail.com

4. **Installer/Configurer un serveur SMTP local**
   ```bash
   sudo apt-get install postfix mailutils
   # Choisir "Internet Site" pendant l'installation
   ```

### Problème 2: Erreur "mail() function failed"
**Solution: Installer sSMTP (alternative légère)**
```bash
# Installation
sudo apt-get install ssmtp

# Configuration
sudo nano /etc/ssmtp/ssmtp.conf
```

Ajouter:
```
root=papaahmadmbow@gmail.com
mailhub=smtp.gmail.com:587
AuthUser=papaahmadmbow@gmail.com
AuthPass=VOTRE_MOT_DE_PASSE_APPLICATION_GMAIL
UseSTARTTLS=YES
FromLineOverride=YES
```

### Problème 3: Besoin d'un mot de passe d'application Gmail
**Étapes:**
1. Aller sur: https://myaccount.google.com/security
2. Activer l'authentification à 2 facteurs
3. Aller dans "Mots de passe des applications"
4. Créer un nouveau mot de passe pour "Mail"
5. Utiliser ce mot de passe dans la configuration sSMTP

---

## 📊 Structure du Message Email Reçu

Format HTML élégant avec:
- En-tête vert (gradient I2SN)
- Informations du contact (nom, email, téléphone, sujet)
- Message formaté
- Footer avec copyright

---

## 🔧 Alternative: Utiliser un Service SMTP Externe

### Option A: Gmail SMTP (Recommandé)
Modifier `send_mail_simple.php` pour utiliser Gmail SMTP directement ou installer PHPMailer:

```bash
# Installation de Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Installation de PHPMailer
cd /home/ahmadmbow/I2SN_SCHOOL
composer require phpmailer/phpmailer

# Utiliser send_mail.php au lieu de send_mail_simple.php
```

### Option B: Service Email Transactionnel
Services gratuits recommandés:
- **SendGrid**: 100 emails/jour gratuits
- **Mailgun**: 5000 emails/mois gratuits
- **Brevo (ex-Sendinblue)**: 300 emails/jour gratuits

---

## 📝 Fichiers de Logs

### contact_messages.log
Si l'email échoue, les messages sont sauvegardés dans ce fichier.

Voir les messages:
```bash
cat /home/ahmadmbow/I2SN_SCHOOL/contact_messages.log
```

Format: `DATE | NOM | EMAIL | PHONE | SUJET | MESSAGE`

---

## ✨ Fonctionnalités Actuelles

✅ Validation des champs (nom, email, sujet, message)
✅ Email au format HTML élégant
✅ Bouton "Répondre" qui pointe vers l'email de l'expéditeur
✅ Sauvegarde de secours en cas d'échec
✅ Messages d'erreur et de succès clairs
✅ Page de test dédiée
✅ Debug mode pour le développement

---

## 🚀 Prochaines Étapes

1. ✅ **Tester l'envoi** depuis test_contact.html
2. ✅ **Vérifier la réception** dans papaahmadmbow@gmail.com
3. ⏳ **Configurer SMTP** si les emails n'arrivent pas
4. ⏳ **Tester depuis le site** réel (contact.html)
5. ⏳ **Ajouter une notification** WhatsApp (optionnel)

---

## 📞 Support

En cas de problème, vérifier:
1. Les logs PHP: `/var/log/apache2/error.log`
2. Le fichier de sauvegarde: `contact_messages.log`
3. Le serveur PHP est bien démarré: `http://localhost:8000`

---

**Dernière mise à jour**: 8 octobre 2025
**Développeur**: Ahmad Mbow
**Email de réception**: papaahmadmbow@gmail.com
