#!/bin/bash

# Script pour corriger les permissions PostgreSQL
# I2SN School Management System

echo "🔧 Correction des permissions PostgreSQL..."

# Donner toutes les permissions à l'utilisateur ahmadmbow
sudo -u postgres psql -d i2sn_school << EOF
-- Donner les permissions sur toutes les tables existantes
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO ahmadmbow;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO ahmadmbow;
GRANT ALL PRIVILEGES ON SCHEMA public TO ahmadmbow;

-- Configurer les permissions par défaut pour les futures tables
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO ahmadmbow;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO ahmadmbow;

-- Donner le droit de connexion
GRANT CONNECT ON DATABASE i2sn_school TO ahmadmbow;

-- Afficher un résumé
SELECT 'Permissions accordées avec succès!' as status;
EOF

echo ""
echo "✅ Permissions corrigées avec succès!"
echo ""
echo "Test de connexion:"
psql -U ahmadmbow -d i2sn_school -c "SELECT 'Connexion OK - ' || COUNT(*) || ' utilisateurs trouvés' as resultat FROM users;"
echo ""
echo "Vous pouvez maintenant utiliser votre application."
