#!/bin/bash

echo "================================================"
echo "🧪 TEST DU SYSTÈME D'ENVOI D'EMAILS I2SN"
echo "================================================"
echo ""

# Couleurs
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# 1. Vérifier PHP
echo "1️⃣  Vérification de PHP..."
if command -v php &> /dev/null; then
    PHP_VERSION=$(php -v | head -n 1)
    echo -e "${GREEN}✅ PHP installé: $PHP_VERSION${NC}"
else
    echo -e "${RED}❌ PHP n'est pas installé${NC}"
    exit 1
fi

# 2. Vérifier sendmail
echo ""
echo "2️⃣  Vérification de sendmail..."
if command -v sendmail &> /dev/null; then
    SENDMAIL_PATH=$(which sendmail)
    echo -e "${GREEN}✅ Sendmail trouvé: $SENDMAIL_PATH${NC}"
else
    echo -e "${RED}❌ Sendmail n'est pas installé${NC}"
    echo -e "${YELLOW}   Installation recommandée: sudo apt-get install sendmail${NC}"
fi

# 3. Vérifier les fichiers
echo ""
echo "3️⃣  Vérification des fichiers..."
files=("send_mail_simple.php" "test_contact.html" "contact.html")
for file in "${files[@]}"; do
    if [ -f "$file" ]; then
        echo -e "${GREEN}✅ $file existe${NC}"
    else
        echo -e "${RED}❌ $file manquant${NC}"
    fi
done

# 4. Test de syntaxe PHP
echo ""
echo "4️⃣  Test de syntaxe PHP..."
if php -l send_mail_simple.php &> /dev/null; then
    echo -e "${GREEN}✅ send_mail_simple.php: Syntaxe correcte${NC}"
else
    echo -e "${RED}❌ send_mail_simple.php: Erreur de syntaxe${NC}"
    php -l send_mail_simple.php
fi

# 5. Vérifier si le serveur PHP tourne
echo ""
echo "5️⃣  Vérification du serveur PHP..."
if curl -s http://localhost:8000 &> /dev/null; then
    echo -e "${GREEN}✅ Serveur PHP actif sur http://localhost:8000${NC}"
else
    echo -e "${YELLOW}⚠️  Serveur PHP non accessible${NC}"
    echo -e "${YELLOW}   Démarrez-le avec: php -S localhost:8000${NC}"
fi

# 6. Test d'envoi d'email
echo ""
echo "6️⃣  Test d'envoi d'email..."
echo -e "${YELLOW}   Envoi d'un email de test...${NC}"

RESPONSE=$(curl -s -X POST http://localhost:8000/send_mail_simple.php \
  -d "name=Test Automatique" \
  -d "email=test@i2sn.edu.sn" \
  -d "phone=777123456" \
  -d "subject=Test Système Email" \
  -d "message=Ceci est un test automatique du système d'envoi d'emails I2SN")

if echo "$RESPONSE" | grep -q "success"; then
    echo -e "${GREEN}✅ Email de test envoyé avec succès!${NC}"
    echo ""
    echo "📊 Réponse du serveur:"
    echo "$RESPONSE" | python3 -m json.tool 2>/dev/null || echo "$RESPONSE"
else
    echo -e "${RED}❌ Échec de l'envoi${NC}"
    echo ""
    echo "📊 Réponse du serveur:"
    echo "$RESPONSE"
fi

# 7. Vérifier les logs
echo ""
echo "7️⃣  Vérification des logs..."
if [ -f "contact_messages.log" ]; then
    LOG_LINES=$(wc -l < contact_messages.log)
    echo -e "${GREEN}✅ Fichier de log existe ($LOG_LINES messages sauvegardés)${NC}"
    echo ""
    echo "📝 Dernières entrées du log:"
    tail -n 3 contact_messages.log
else
    echo -e "${YELLOW}⚠️  Aucun log de secours encore créé${NC}"
fi

# Résumé
echo ""
echo "================================================"
echo "📋 RÉSUMÉ"
echo "================================================"
echo ""
echo "✅ Système configuré pour: papaahmadmbow@gmail.com"
echo "🌐 Page de test: http://localhost:8000/test_contact.html"
echo "📧 Page contact: http://localhost:8000/contact.html"
echo ""
echo "📖 Documentation complète: EMAIL_SETUP_GUIDE.md"
echo ""
echo "================================================"
