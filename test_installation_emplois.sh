#!/bin/bash

# ================================================
# Script de Test - Emplois du Temps I2SN
# ================================================
# Ce script vérifie que tout est correctement installé

echo "================================================"
echo "TEST DE L'INSTALLATION - EMPLOIS DU TEMPS I2SN"
echo "================================================"
echo ""

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration
DB_NAME="i2sn_school"
DB_USER="$USER"  # Utiliser l'utilisateur système actuel

echo "📋 Configuration détectée:"
echo "   Base de données: $DB_NAME"
echo "   Utilisateur: $DB_USER"
echo ""

# Test 1: Vérifier que PostgreSQL fonctionne
echo "1️⃣  Test de connexion PostgreSQL..."
if psql -U $DB_USER -d $DB_NAME -c "SELECT 1;" > /dev/null 2>&1; then
    echo -e "${GREEN}✅ PostgreSQL fonctionne${NC}"
else
    echo -e "${RED}❌ Erreur: Impossible de se connecter à PostgreSQL${NC}"
    echo "   Vérifiez que PostgreSQL est démarré:"
    echo "   sudo systemctl start postgresql"
    exit 1
fi
echo ""

# Test 2: Vérifier que la base de données existe
echo "2️⃣  Test de la base de données '$DB_NAME'..."
if psql -U $DB_USER -lqt | cut -d \| -f 1 | grep -qw $DB_NAME; then
    echo -e "${GREEN}✅ Base de données existe${NC}"
else
    echo -e "${RED}❌ Erreur: Base de données '$DB_NAME' non trouvée${NC}"
    exit 1
fi
echo ""

# Test 3: Vérifier que les nouvelles tables existent
echo "3️⃣  Test des tables..."

check_table() {
    table=$1
    if psql -U $DB_USER -d $DB_NAME -c "\dt $table" 2>&1 | grep -q "$table"; then
        echo -e "   ${GREEN}✅ Table '$table' existe${NC}"
        return 0
    else
        echo -e "   ${RED}❌ Table '$table' manquante${NC}"
        return 1
    fi
}

check_table "emplois_creneaux"
TABLE1=$?
check_table "creneaux_horaires"
TABLE2=$?

if [ $TABLE1 -ne 0 ] || [ $TABLE2 -ne 0 ]; then
    echo ""
    echo -e "${YELLOW}⚠️  Les tables n'existent pas encore.${NC}"
    echo "   Exécutez le script SQL d'installation:"
    echo "   psql -U $DB_USER -d $DB_NAME -f setup_emplois_creneaux.sql"
    echo ""
    read -p "Voulez-vous l'exécuter maintenant? (o/n) " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Oo]$ ]]; then
        echo "   Installation en cours..."
        if psql -U $DB_USER -d $DB_NAME -f setup_emplois_creneaux.sql > /dev/null 2>&1; then
            echo -e "   ${GREEN}✅ Tables créées avec succès${NC}"
        else
            echo -e "   ${RED}❌ Erreur lors de la création des tables${NC}"
            exit 1
        fi
    else
        echo "   Installation annulée. Relancez ce script après l'installation."
        exit 1
    fi
fi
echo ""

# Test 4: Vérifier les indexes
echo "4️⃣  Test des indexes..."
INDEX_COUNT=$(psql -U $DB_USER -d $DB_NAME -t -c "
    SELECT COUNT(*) 
    FROM pg_indexes 
    WHERE tablename = 'emplois_creneaux';
")

if [ $INDEX_COUNT -ge 6 ]; then
    echo -e "${GREEN}✅ $INDEX_COUNT indexes trouvés${NC}"
else
    echo -e "${YELLOW}⚠️  Seulement $INDEX_COUNT indexes trouvés (6 attendus)${NC}"
fi
echo ""

# Test 5: Vérifier la vue
echo "5️⃣  Test de la vue 'vue_emplois_complets'..."
if psql -U $DB_USER -d $DB_NAME -c "\dv vue_emplois_complets" 2>&1 | grep -q "vue_emplois_complets"; then
    echo -e "${GREEN}✅ Vue existe${NC}"
else
    echo -e "${RED}❌ Vue 'vue_emplois_complets' manquante${NC}"
fi
echo ""

# Test 6: Vérifier la fonction
echo "6️⃣  Test de la fonction 'get_emploi_professeur'..."
if psql -U $DB_USER -d $DB_NAME -c "\df get_emploi_professeur" 2>&1 | grep -q "get_emploi_professeur"; then
    echo -e "${GREEN}✅ Fonction existe${NC}"
else
    echo -e "${RED}❌ Fonction 'get_emploi_professeur' manquante${NC}"
fi
echo ""

# Test 7: Vérifier les données initiales
echo "7️⃣  Test des créneaux horaires prédéfinis..."
CRENEAU_COUNT=$(psql -U $DB_USER -d $DB_NAME -t -c "SELECT COUNT(*) FROM creneaux_horaires;")
if [ $CRENEAU_COUNT -ge 5 ]; then
    echo -e "${GREEN}✅ $CRENEAU_COUNT créneaux horaires trouvés${NC}"
else
    echo -e "${YELLOW}⚠️  Seulement $CRENEAU_COUNT créneaux horaires (5 attendus)${NC}"
fi
echo ""

# Test 8: Vérifier les tables liées
echo "8️⃣  Test des tables requises..."
check_table "filieres"
check_table "niveaux"
check_table "matieres"
check_table "semestres"
check_table "users"
echo ""

# Test 9: Compter les données existantes
echo "9️⃣  Statistiques des données existantes..."
CRENEAUX_EXISTANTS=$(psql -U $DB_USER -d $DB_NAME -t -c "SELECT COUNT(*) FROM emplois_creneaux;")
PROFESSEURS=$(psql -U $DB_USER -d $DB_NAME -t -c "SELECT COUNT(*) FROM users WHERE role='teacher';")
FILIERES=$(psql -U $DB_USER -d $DB_NAME -t -c "SELECT COUNT(*) FROM filieres;")
MATIERES=$(psql -U $DB_USER -d $DB_NAME -t -c "SELECT COUNT(*) FROM matieres;")

echo "   📊 Créneaux programmés: $CRENEAUX_EXISTANTS"
echo "   👨‍🏫 Professeurs: $PROFESSEURS"
echo "   🎓 Filières: $FILIERES"
echo "   📚 Matières: $MATIERES"
echo ""

# Test 10: Vérifier les fichiers PHP
echo "🔟 Test des fichiers PHP..."
if [ -f "secretary_dashboard.php" ]; then
    echo -e "   ${GREEN}✅ secretary_dashboard.php existe${NC}"
else
    echo -e "   ${RED}❌ secretary_dashboard.php manquant${NC}"
fi

if [ -f "teacher_dashboard.php" ]; then
    echo -e "   ${GREEN}✅ teacher_dashboard.php existe${NC}"
else
    echo -e "   ${RED}❌ teacher_dashboard.php manquant${NC}"
fi
echo ""

# Résumé final
echo "================================================"
echo "RÉSUMÉ DU TEST"
echo "================================================"

if [ $TABLE1 -eq 0 ] && [ $TABLE2 -eq 0 ]; then
    echo -e "${GREEN}✅ Installation complète et fonctionnelle${NC}"
    echo ""
    echo "🎉 Vous pouvez maintenant utiliser la gestion des emplois du temps!"
    echo ""
    echo "📖 Prochaines étapes:"
    echo "   1. Connectez-vous en tant que secrétaire"
    echo "   2. Allez dans 'Emplois du Temps'"
    echo "   3. Cliquez sur '+ Ajouter un créneau'"
    echo "   4. Remplissez le formulaire"
    echo "   5. Assignez un professeur"
    echo "   6. Le professeur verra automatiquement son cours!"
    echo ""
    echo "📚 Documentation:"
    echo "   - Guide complet: GUIDE_EMPLOIS_TEMPS.md"
    echo "   - Détails techniques: AMELIORATION_EMPLOIS_TEMPS.md"
else
    echo -e "${YELLOW}⚠️  Installation incomplète${NC}"
    echo ""
    echo "Veuillez exécuter le script SQL d'installation:"
    echo "psql -U $DB_USER -d $DB_NAME -f setup_emplois_creneaux.sql"
fi

echo ""
echo "================================================"
echo "Test terminé - $(date)"
echo "================================================"
