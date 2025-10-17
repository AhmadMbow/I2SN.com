#!/bin/bash

# Script de configuration de la base de données I2SN School
# Date: 8 octobre 2025

echo "=========================================="
echo "  Configuration Base de Données I2SN    "
echo "=========================================="
echo ""

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Configuration par défaut
DB_NAME="i2sn_school"
DB_USER="${DB_USER:-postgres}"
DB_HOST="${DB_HOST:-localhost}"
DB_PORT="${DB_PORT:-5432}"

echo -e "${YELLOW}Configuration:${NC}"
echo "  Base de données: $DB_NAME"
echo "  Utilisateur: $DB_USER"
echo "  Hôte: $DB_HOST"
echo "  Port: $DB_PORT"
echo ""

# Vérifier si PostgreSQL est installé
if ! command -v psql &> /dev/null; then
    echo -e "${RED}Erreur: PostgreSQL n'est pas installé ou psql n'est pas dans le PATH${NC}"
    echo "Installez PostgreSQL avec: sudo apt-get install postgresql postgresql-contrib"
    exit 1
fi

# Vérifier si PostgreSQL est démarré
if ! pg_isready -h $DB_HOST -p $DB_PORT &> /dev/null; then
    echo -e "${YELLOW}PostgreSQL ne semble pas être démarré.${NC}"
    echo "Démarrez le service avec: sudo systemctl start postgresql"
    read -p "Voulez-vous que je tente de le démarrer maintenant? (o/n) " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Oo]$ ]]; then
        sudo systemctl start postgresql
        sleep 2
    else
        exit 1
    fi
fi

echo ""
echo -e "${YELLOW}Étape 1: Suppression de la base de données existante (si elle existe)${NC}"
read -p "Voulez-vous supprimer la base de données existante '$DB_NAME'? (o/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Oo]$ ]]; then
    psql -h $DB_HOST -p $DB_PORT -U $DB_USER -c "DROP DATABASE IF EXISTS $DB_NAME;" 2>/dev/null
    echo -e "${GREEN}✓ Base de données supprimée (si elle existait)${NC}"
fi

echo ""
echo -e "${YELLOW}Étape 2: Création de la base de données${NC}"
psql -h $DB_HOST -p $DB_PORT -U $DB_USER -c "CREATE DATABASE $DB_NAME;"

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Base de données '$DB_NAME' créée avec succès${NC}"
else
    echo -e "${RED}✗ Erreur lors de la création de la base de données${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Étape 3: Exécution du script de création des tables et insertion des données${NC}"
psql -h $DB_HOST -p $DB_PORT -U $DB_USER -d $DB_NAME -f create_database.sql

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Tables créées et données insérées avec succès${NC}"
else
    echo -e "${RED}✗ Erreur lors de l'exécution du script${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Étape 4: Vérification de la base de données${NC}"
echo "Tables créées:"
psql -h $DB_HOST -p $DB_PORT -U $DB_USER -d $DB_NAME -c "\dt"

echo ""
echo -e "${GREEN}=========================================="
echo "  Configuration terminée avec succès!   "
echo "==========================================${NC}"
echo ""
echo "Pour vous connecter à la base de données:"
echo "  psql -h $DB_HOST -p $DB_PORT -U $DB_USER -d $DB_NAME"
echo ""
echo "Pour mettre à jour le fichier de configuration PHP:"
echo "  Hôte: $DB_HOST"
echo "  Port: $DB_PORT"
echo "  Base de données: $DB_NAME"
echo "  Utilisateur: $DB_USER"
echo ""
