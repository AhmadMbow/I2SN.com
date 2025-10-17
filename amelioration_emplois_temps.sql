-- ================================================
-- AMÉLIORATION DE LA GESTION DES EMPLOIS DU TEMPS
-- ================================================
-- Date : 11 octobre 2024
-- Auteur : Équipe Dev I2SN
-- Description : Nouvelle structure pour une gestion complète des emplois du temps

-- ================================================
-- ÉTAPE 1 : Créer la nouvelle table pour les créneaux détaillés
-- ================================================

-- Table pour stocker les détails de chaque créneau
CREATE TABLE IF NOT EXISTS emplois_creneaux (
    id SERIAL PRIMARY KEY,
    filiere_id INTEGER REFERENCES filieres(id) ON DELETE CASCADE,
    niveau_id INTEGER REFERENCES niveaux(id) ON DELETE CASCADE,
    semestre_id INTEGER REFERENCES semestres(id) ON DELETE SET NULL,
    jour VARCHAR(20) NOT NULL CHECK (jour IN ('lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi')),
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    matiere_id INTEGER REFERENCES matieres(id) ON DELETE CASCADE,
    professeur_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    salle VARCHAR(50),
    type_cours VARCHAR(20) CHECK (type_cours IN ('cours', 'td', 'tp', 'exam')) DEFAULT 'cours',
    couleur VARCHAR(7) DEFAULT '#667eea',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_creneau UNIQUE (filiere_id, niveau_id, jour, heure_debut, heure_fin)
);

-- Index pour améliorer les performances
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_filiere ON emplois_creneaux(filiere_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_niveau ON emplois_creneaux(niveau_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_jour ON emplois_creneaux(jour);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_professeur ON emplois_creneaux(professeur_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_matiere ON emplois_creneaux(matiere_id);

-- ================================================
-- ÉTAPE 2 : Créer une table pour les créneaux prédéfinis
-- ================================================

CREATE TABLE IF NOT EXISTS creneaux_horaires (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    ordre INTEGER NOT NULL,
    actif BOOLEAN DEFAULT TRUE
);

-- Insérer les créneaux horaires standards
INSERT INTO creneaux_horaires (nom, heure_debut, heure_fin, ordre, actif) VALUES
('Créneau 1', '08:00:00', '10:00:00', 1, TRUE),
('Créneau 2', '10:00:00', '12:00:00', 2, TRUE),
('Créneau 3', '14:00:00', '16:00:00', 3, TRUE),
('Créneau 4', '16:00:00', '18:00:00', 4, TRUE),
('Créneau 5', '18:00:00', '20:00:00', 5, FALSE)
ON CONFLICT DO NOTHING;

-- ================================================
-- ÉTAPE 3 : Vue pour récupérer les emplois du temps avec toutes les infos
-- ================================================

CREATE OR REPLACE VIEW vue_emplois_complets AS
SELECT 
    ec.id,
    ec.jour,
    ec.heure_debut,
    ec.heure_fin,
    ec.salle,
    ec.type_cours,
    ec.couleur,
    ec.created_at,
    ec.updated_at,
    -- Informations filière
    f.id AS filiere_id,
    f.nom AS filiere_nom,
    -- Informations niveau
    n.id AS niveau_id,
    n.code AS niveau_code,
    n.nom AS niveau_nom,
    -- Informations semestre
    s.id AS semestre_id,
    s.nom AS semestre_nom,
    -- Informations matière
    m.id AS matiere_id,
    m.nom AS matiere_nom,
    m.code AS matiere_code,
    -- Informations professeur
    u.id AS professeur_id,
    CONCAT(u.prenom, ' ', u.nom) AS professeur_nom,
    u.email AS professeur_email,
    -- Créneau formaté
    CONCAT(
        TO_CHAR(ec.heure_debut, 'HH24:MI'),
        ' - ',
        TO_CHAR(ec.heure_fin, 'HH24:MI')
    ) AS creneau_horaire
FROM emplois_creneaux ec
LEFT JOIN filieres f ON ec.filiere_id = f.id
LEFT JOIN niveaux n ON ec.niveau_id = n.id
LEFT JOIN semestres s ON ec.semestre_id = s.id
LEFT JOIN matieres m ON ec.matiere_id = m.id
LEFT JOIN users u ON ec.professeur_id = u.id AND u.role = 'teacher'
ORDER BY 
    CASE ec.jour
        WHEN 'lundi' THEN 1
        WHEN 'mardi' THEN 2
        WHEN 'mercredi' THEN 3
        WHEN 'jeudi' THEN 4
        WHEN 'vendredi' THEN 5
        WHEN 'samedi' THEN 6
        ELSE 7
    END,
    ec.heure_debut;

-- ================================================
-- ÉTAPE 4 : Fonction pour obtenir l'emploi du temps d'un professeur
-- ================================================

CREATE OR REPLACE FUNCTION get_emploi_professeur(prof_id INTEGER)
RETURNS TABLE (
    id INTEGER,
    jour VARCHAR(20),
    heure_debut TIME,
    heure_fin TIME,
    matiere_nom VARCHAR(100),
    filiere_nom VARCHAR(100),
    niveau_code VARCHAR(10),
    salle VARCHAR(50),
    type_cours VARCHAR(20),
    couleur VARCHAR(7)
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        ec.id,
        ec.jour,
        ec.heure_debut,
        ec.heure_fin,
        m.nom AS matiere_nom,
        f.nom AS filiere_nom,
        n.code AS niveau_code,
        ec.salle,
        ec.type_cours,
        ec.couleur
    FROM emplois_creneaux ec
    LEFT JOIN matieres m ON ec.matiere_id = m.id
    LEFT JOIN filieres f ON ec.filiere_id = f.id
    LEFT JOIN niveaux n ON ec.niveau_id = n.id
    WHERE ec.professeur_id = prof_id
    ORDER BY 
        CASE ec.jour
            WHEN 'lundi' THEN 1
            WHEN 'mardi' THEN 2
            WHEN 'mercredi' THEN 3
            WHEN 'jeudi' THEN 4
            WHEN 'vendredi' THEN 5
            WHEN 'samedi' THEN 6
            ELSE 7
        END,
        ec.heure_debut;
END;
$$ LANGUAGE plpgsql;

-- ================================================
-- ÉTAPE 5 : Trigger pour mettre à jour updated_at automatiquement
-- ================================================

CREATE OR REPLACE FUNCTION update_modified_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_emplois_creneaux_modtime
    BEFORE UPDATE ON emplois_creneaux
    FOR EACH ROW
    EXECUTE FUNCTION update_modified_column();

-- ================================================
-- ÉTAPE 6 : Données de test (optionnel)
-- ================================================

-- Exemples de créneaux pour tester
-- Décommentez si vous voulez des données de test

/*
INSERT INTO emplois_creneaux 
(filiere_id, niveau_id, semestre_id, jour, heure_debut, heure_fin, matiere_id, professeur_id, salle, type_cours, couleur)
VALUES
-- Lundi
(1, 1, 1, 'lundi', '08:00:00', '10:00:00', 1, 2, 'Salle A1', 'cours', '#667eea'),
(1, 1, 1, 'lundi', '10:00:00', '12:00:00', 2, 3, 'Salle A2', 'td', '#4facfe'),
(1, 1, 1, 'lundi', '14:00:00', '16:00:00', 3, 4, 'Lab Info', 'tp', '#43e97b'),

-- Mardi
(1, 1, 1, 'mardi', '08:00:00', '10:00:00', 4, 2, 'Salle B1', 'cours', '#f093fb'),
(1, 1, 1, 'mardi', '10:00:00', '12:00:00', 5, 3, 'Salle B2', 'cours', '#fa709a');
*/

-- ================================================
-- NOTES D'UTILISATION
-- ================================================

-- Pour insérer un nouveau créneau :
-- INSERT INTO emplois_creneaux (filiere_id, niveau_id, jour, heure_debut, heure_fin, matiere_id, professeur_id, salle)
-- VALUES (1, 1, 'lundi', '08:00:00', '10:00:00', 1, 2, 'Salle A1');

-- Pour obtenir l'emploi d'un professeur :
-- SELECT * FROM get_emploi_professeur(2);

-- Pour obtenir l'emploi d'une filière/niveau :
-- SELECT * FROM vue_emplois_complets WHERE filiere_id = 1 AND niveau_id = 1;

-- Pour supprimer un créneau :
-- DELETE FROM emplois_creneaux WHERE id = 1;

-- ================================================
-- FIN DU SCRIPT
-- ================================================

COMMENT ON TABLE emplois_creneaux IS 'Table principale pour stocker les créneaux d''emploi du temps avec tous les détails';
COMMENT ON TABLE creneaux_horaires IS 'Table de référence pour les créneaux horaires standards';
COMMENT ON VIEW vue_emplois_complets IS 'Vue complète des emplois du temps avec toutes les informations jointes';
COMMENT ON FUNCTION get_emploi_professeur IS 'Fonction pour récupérer l''emploi du temps d''un professeur spécifique';
