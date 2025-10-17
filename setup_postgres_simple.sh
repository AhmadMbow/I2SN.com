#!/bin/bash

echo "=========================================="
echo "  Configuration PostgreSQL Simplifiée"
echo "=========================================="
echo ""

# Couleurs
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${YELLOW}Étape 1: Création de l'utilisateur PostgreSQL${NC}"
sudo -u postgres psql -c "CREATE USER ahmadmbow WITH PASSWORD 'i2sn2025';" 2>/dev/null || echo "Utilisateur existe déjà"

echo ""
echo -e "${YELLOW}Étape 2: Donner les droits de création de base${NC}"
sudo -u postgres psql -c "ALTER USER ahmadmbow CREATEDB;"

echo ""
echo -e "${YELLOW}Étape 3: Création de la base de données${NC}"
sudo -u postgres psql -c "DROP DATABASE IF EXISTS i2sn_school;"
sudo -u postgres psql -c "CREATE DATABASE i2sn_school OWNER ahmadmbow;"

echo ""
echo -e "${YELLOW}Étape 4: Import du schéma${NC}"
sudo -u postgres psql -d i2sn_school -f create_database.sql

echo ""
echo -e "${GREEN}=========================================="
echo "  Configuration terminée avec succès!"
echo "==========================================${NC}"
echo ""
echo "Informations de connexion:"
echo "  Base de données: i2sn_school"
echo "  Utilisateur: ahmadmbow"
echo "  Mot de passe: i2sn2025"
echo ""
echo "Pour tester:"
echo "  psql -U ahmadmbow -d i2sn_school -h localhost"
echo ""
