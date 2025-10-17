-- ================================================
-- CONFIGURATION DES EMPLOIS DU TEMPS - I2SN SCHOOL
-- ================================================

-- Table pour les créneaux détaillés
CREATE TABLE IF NOT EXISTS emplois_creneaux (
    id SERIAL PRIMARY KEY,
    filiere_id INTEGER REFERENCES filieres(id) ON DELETE CASCADE,
    niveau_id INTEGER REFERENCES niveaux(id) ON DELETE CASCADE,
    semestre_id INTEGER REFERENCES semestres(id) ON DELETE SET NULL,
    jour VARCHAR(20) NOT NULL CHECK (jour IN ('Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi')),
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    matiere_id INTEGER REFERENCES matieres(id) ON DELETE CASCADE,
    professeur_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    salle VARCHAR(50),
    type_cours VARCHAR(20) CHECK (type_cours IN ('Cours', 'TD', 'TP', 'Examen', 'Contrôle')) DEFAULT 'Cours',
    couleur VARCHAR(7) DEFAULT '#3b82f6',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index pour performances
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_filiere ON emplois_creneaux(filiere_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_niveau ON emplois_creneaux(niveau_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_jour ON emplois_creneaux(jour);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_professeur ON emplois_creneaux(professeur_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_matiere ON emplois_creneaux(matiere_id);
CREATE INDEX IF NOT EXISTS idx_emplois_creneaux_semestre ON emplois_creneaux(semestre_id);

-- Table pour créneaux horaires prédéfinis
CREATE TABLE IF NOT EXISTS creneaux_horaires (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    ordre INTEGER NOT NULL,
    actif BOOLEAN DEFAULT TRUE
);

-- Insérer des créneaux horaires par défaut
INSERT INTO creneaux_horaires (nom, heure_debut, heure_fin, ordre, actif) VALUES
    ('Créneau 1 (Matin)', '08:00:00', '10:00:00', 1, TRUE),
    ('Créneau 2 (Matin)', '10:15:00', '12:15:00', 2, TRUE),
    ('Créneau 3 (Après-midi)', '14:00:00', '16:00:00', 3, TRUE),
    ('Créneau 4 (Après-midi)', '16:15:00', '18:15:00', 4, TRUE),
    ('Créneau 5 (Soir)', '18:30:00', '20:30:00', 5, TRUE)
ON CONFLICT DO NOTHING;

-- Vue complète des emplois du temps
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
    f.nom AS filiere_nom,
    f.id AS filiere_id,
    n.code AS niveau_code,
    n.id AS niveau_id,
    s.nom AS semestre_nom,
    s.id AS semestre_id,
    m.nom AS matiere_nom,
    m.id AS matiere_id,
    COALESCE(CONCAT(u.prenom, ' ', u.nom), 'Non assigné') AS professeur_nom,
    u.email AS professeur_email,
    ec.professeur_id
FROM emplois_creneaux ec
LEFT JOIN filieres f ON ec.filiere_id = f.id
LEFT JOIN niveaux n ON ec.niveau_id = n.id
LEFT JOIN semestres s ON ec.semestre_id = s.id
LEFT JOIN matieres m ON ec.matiere_id = m.id
LEFT JOIN users u ON ec.professeur_id = u.id AND u.role = 'teacher';

-- Fonction pour récupérer l'emploi du temps d'un professeur
CREATE OR REPLACE FUNCTION get_emploi_professeur(prof_id INTEGER)
RETURNS TABLE (
    id INTEGER,
    jour VARCHAR,
    heure_debut TIME,
    heure_fin TIME,
    matiere_nom VARCHAR,
    filiere_nom VARCHAR,
    niveau_code VARCHAR,
    salle VARCHAR,
    type_cours VARCHAR,
    couleur VARCHAR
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
            WHEN 'Lundi' THEN 1
            WHEN 'Mardi' THEN 2
            WHEN 'Mercredi' THEN 3
            WHEN 'Jeudi' THEN 4
            WHEN 'Vendredi' THEN 5
            WHEN 'Samedi' THEN 6
            ELSE 7
        END,
        ec.heure_debut;
END;
$$ LANGUAGE plpgsql;

-- Trigger pour mettre à jour updated_at
CREATE OR REPLACE FUNCTION update_emplois_creneaux_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_emplois_creneaux_updated_at
    BEFORE UPDATE ON emplois_creneaux
    FOR EACH ROW
    EXECUTE FUNCTION update_emplois_creneaux_updated_at();

-- Commentaires pour la documentation
COMMENT ON TABLE emplois_creneaux IS 'Table principale des créneaux détaillés de l''emploi du temps';
COMMENT ON COLUMN emplois_creneaux.jour IS 'Jour de la semaine (Lundi, Mardi, etc.)';
COMMENT ON COLUMN emplois_creneaux.type_cours IS 'Type: Cours, TD, TP, Examen, Contrôle';
COMMENT ON COLUMN emplois_creneaux.couleur IS 'Couleur hex pour l''affichage (#3b82f6)';
COMMENT ON COLUMN emplois_creneaux.professeur_id IS 'Référence vers users avec role=teacher';

COMMENT ON TABLE creneaux_horaires IS 'Créneaux horaires prédéfinis et réutilisables';
COMMENT ON VIEW vue_emplois_complets IS 'Vue complète avec toutes les informations jointes';
COMMENT ON FUNCTION get_emploi_professeur IS 'Récupère l''emploi du temps complet d''un professeur';
