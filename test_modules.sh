#!/bin/bash

# ============================================
# TEST SCRIPT - I2SN SCHOOL MODULES
# ============================================

echo "🎓 I2SN SCHOOL - TEST DES MODULES MODERNISÉS"
echo "=============================================="
echo ""

# Couleurs
GREEN='\033[0;32m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Compteurs
TOTAL=0
PASSED=0
FAILED=0

# Fonction de test
test_file() {
    TOTAL=$((TOTAL + 1))
    FILE=$1
    NAME=$2
    
    echo -n "[$TOTAL] Test $NAME... "
    
    if [ -f "$FILE" ]; then
        # Test syntaxe PHP
        if [[ $FILE == *.php ]]; then
            if php -l "$FILE" > /dev/null 2>&1; then
                echo -e "${GREEN}✅ OK${NC}"
                PASSED=$((PASSED + 1))
            else
                echo -e "${RED}❌ ERREUR SYNTAXE${NC}"
                FAILED=$((FAILED + 1))
            fi
        else
            echo -e "${GREEN}✅ EXISTE${NC}"
            PASSED=$((PASSED + 1))
        fi
    else
        echo -e "${RED}❌ MANQUANT${NC}"
        FAILED=$((FAILED + 1))
    fi
}

echo "📊 TEST DES FICHIERS PHP"
echo "------------------------"
test_file "student_dashboard.php" "Student Dashboard PHP"
test_file "gerer_emplois.php" "Gestion Emplois PHP"
test_file "ajouter_emploi.php" "Ajout Emploi PHP"
test_file "gerer_annonces.php" "Gestion Annonces PHP"
test_file "gerer_personnes.php" "Gestion Personnes PHP"
echo ""

echo "🎨 TEST DES FICHIERS CSS"
echo "------------------------"
test_file "student_dashboard_modern.css" "Student Dashboard CSS"
test_file "gerer_emplois_modern.css" "Gestion Emplois CSS"
test_file "ajouter_emploi_modern.css" "Ajout Emploi CSS"
test_file "gerer_annonces_modern.css" "Gestion Annonces CSS"
test_file "gerer_personnes_modern.css" "Gestion Personnes CSS"
echo ""

echo "⚡ TEST DES FICHIERS JAVASCRIPT"
echo "-------------------------------"
test_file "student_dashboard.js" "Student Dashboard JS"
test_file "gerer_emplois.js" "Gestion Emplois JS"
test_file "ajouter_emploi.js" "Ajout Emploi JS"
test_file "gerer_annonces_modern.js" "Gestion Annonces JS"
test_file "gerer_personnes_modern.js" "Gestion Personnes JS"
echo ""

echo "📚 TEST DE LA DOCUMENTATION"
echo "---------------------------"
test_file "AMELIORATION_GERER_ANNONCES.md" "Doc Annonces"
test_file "AMELIORATION_GERER_PERSONNES.md" "Doc Personnes"
test_file "RECAPITULATIF_COMPLET.md" "Récapitulatif"
echo ""

echo "🔍 TEST FICHIERS DEBUG"
echo "----------------------"
test_file "debug_emploi.php" "Debug Emploi"
test_file "BUG_FIX_FORM_LOOP.md" "Doc Bug Fix"
echo ""

# Résumé
echo "=============================================="
echo "📊 RÉSUMÉ DES TESTS"
echo "=============================================="
echo -e "Total tests  : ${BLUE}$TOTAL${NC}"
echo -e "Réussis      : ${GREEN}$PASSED${NC}"
echo -e "Échoués      : ${RED}$FAILED${NC}"
echo ""

if [ $FAILED -eq 0 ]; then
    echo -e "${GREEN}🎉 TOUS LES TESTS SONT PASSÉS !${NC}"
    echo "✅ Le système I2SN School est prêt à être utilisé."
else
    echo -e "${RED}⚠️  $FAILED TEST(S) ÉCHOUÉ(S)${NC}"
    echo "Veuillez vérifier les fichiers manquants ou avec erreurs."
fi

echo ""
echo "=============================================="
echo "🚀 URLS DE TEST"
echo "=============================================="
echo "Student Dashboard  : http://localhost:8000/student_dashboard.php"
echo "Gestion Emplois    : http://localhost:8000/gerer_emplois.php"
echo "Ajout Emploi       : http://localhost:8000/ajouter_emploi.php"
echo "Gestion Annonces   : http://localhost:8000/gerer_annonces.php"
echo "Gestion Personnes  : http://localhost:8000/gerer_personnes.php"
echo "Debug Emploi       : http://localhost:8000/debug_emploi.php"
echo ""
echo "=============================================="
echo "💡 COMMANDES UTILES"
echo "=============================================="
echo "Démarrer serveur   : php -S localhost:8000"
echo "Test syntaxe       : php -l fichier.php"
echo "Logs PHP           : tail -f /var/log/php_errors.log"
echo "PostgreSQL         : psql -U postgres -d i2sn_school"
echo ""

exit $FAILED
