-- Script de création de la base de données I2SN School pour PostgreSQL
-- Date: 8 octobre 2025

-- Créer la base de données (à exécuter en tant que superutilisateur)
-- CREATE DATABASE i2sn_school;
-- \c i2sn_school

-- Supprimer les tables existantes si elles existent (dans l'ordre inverse des dépendances)
DROP TABLE IF EXISTS presences CASCADE;
DROP TABLE IF EXISTS prof_matieres CASCADE;
DROP TABLE IF EXISTS notes CASCADE;
DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS matiere_filiere_niveau CASCADE;
DROP TABLE IF EXISTS emplois CASCADE;
DROP TABLE IF EXISTS etudiants CASCADE;
DROP TABLE IF EXISTS matieres CASCADE;
DROP TABLE IF EXISTS annonces CASCADE;
DROP TABLE IF EXISTS semestres CASCADE;
DROP TABLE IF EXISTS niveaux CASCADE;
DROP TABLE IF EXISTS filieres CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TYPE IF EXISTS statut_presence CASCADE;

-- Créer le type ENUM pour le statut de présence
CREATE TYPE statut_presence AS ENUM ('present', 'absent');

-- Table: users
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100),
    prenom VARCHAR(100),
    email VARCHAR(150) UNIQUE,
    username VARCHAR(100) UNIQUE,
    password VARCHAR(255),
    role VARCHAR(20)
);

-- Table: filieres
CREATE TABLE filieres (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100)
);

-- Table: niveaux
CREATE TABLE niveaux (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50)
);

-- Table: semestres
CREATE TABLE semestres (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(50)
);

-- Table: annonces
CREATE TABLE annonces (
    id SERIAL PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    contenu TEXT NOT NULL,
    date_publication TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL
);

-- Table: matieres
CREATE TABLE matieres (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(100),
    filiere_id INTEGER REFERENCES filieres(id),
    niveau_id INTEGER REFERENCES niveaux(id)
);

-- Table: etudiants
CREATE TABLE etudiants (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    filiere_id INTEGER NOT NULL REFERENCES filieres(id) ON DELETE CASCADE,
    niveau_id INTEGER NOT NULL REFERENCES niveaux(id) ON DELETE CASCADE
);

-- Table: emplois (emploi du temps)
CREATE TABLE emplois (
    id SERIAL PRIMARY KEY,
    jour VARCHAR(20),
    filiere_id INTEGER REFERENCES filieres(id),
    niveau_id INTEGER REFERENCES niveaux(id),
    creneau1 INTEGER DEFAULT 0,
    creneau2 INTEGER DEFAULT 0,
    creneau3 INTEGER DEFAULT 0,
    creneau4 INTEGER DEFAULT 0,
    semestre_id INTEGER REFERENCES semestres(id)
);

-- Table: matiere_filiere_niveau (table de liaison)
CREATE TABLE matiere_filiere_niveau (
    id SERIAL PRIMARY KEY,
    matiere_id INTEGER NOT NULL REFERENCES matieres(id),
    filiere_id INTEGER NOT NULL REFERENCES filieres(id),
    niveau_id INTEGER NOT NULL REFERENCES niveaux(id)
);

-- Table: messages
CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    sender_id INTEGER REFERENCES users(id),
    receiver_filiere_id INTEGER REFERENCES filieres(id),
    receiver_niveau_id INTEGER REFERENCES niveaux(id),
    titre VARCHAR(255),
    contenu TEXT,
    fichier_pdf VARCHAR(255),
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    lu BOOLEAN DEFAULT false,
    expiration_date TIMESTAMP
);

-- Table: notes
CREATE TABLE notes (
    id SERIAL PRIMARY KEY,
    etudiant_id INTEGER REFERENCES users(id),
    matiere_id INTEGER REFERENCES matieres(id),
    semestre_id INTEGER REFERENCES semestres(id),
    note NUMERIC(5,2),
    date_saisie TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table: prof_matieres (association professeurs-matières)
CREATE TABLE prof_matieres (
    id SERIAL PRIMARY KEY,
    professeur_id INTEGER REFERENCES users(id),
    matiere_id INTEGER REFERENCES matieres(id)
);

-- Table: presences
CREATE TABLE presences (
    id SERIAL PRIMARY KEY,
    etudiant_id INTEGER NOT NULL REFERENCES etudiants(id),
    matiere_id INTEGER NOT NULL REFERENCES matieres(id),
    date DATE NOT NULL,
    statut statut_presence NOT NULL,
    CONSTRAINT presences_unique_etudiant_matiere_date UNIQUE (etudiant_id, matiere_id, date)
);

-- Insertion des données de base

-- Insertion des utilisateurs
INSERT INTO users (id, nom, prenom, email, username, password, role) VALUES
(9, 'Mbow', 'Ahmad', 'papaahmadmbow@gmail.com', 'ahmadmbow', '$2y$10$XDzKmwZVq1hzbV.ElBj72.BEBe2UGYlRjMKMY4c54KZ7swD5JPUgy', 'admin'),
(3, 'Tendeng', 'Francine', 'secretaire@gmail.com', 'secretaire', '$2y$10$UfX3TqvNaSLU8GGevdFx6.Dvi/8VMHgRiYaIq.XbCvirXdr6ujmX6', 'secretary'),
(10, 'Cisse', 'Malang', 'malang@gmail.com', 'malang', '$2y$10$valJ35mVJYWzbPTsSF6tTenPxZlAgl5RG8gul.5recbra9YcmIyq.', 'student'),
(11, 'Ndongo', 'lamine', 'lamine@gmail.com', 'lamine', '$2y$10$XLC/FFs7CNv9lW/xM4eU/uHQr4Kxb7cGGk23yxZx85WsSO5isozb2', 'student'),
(12, 'Mbow', 'Professeur Babacar', 'bbmbow@gmail.com', 'Babacar', '$2y$10$/kH0DDtxup6Z1fw/CCf5eurlXVXItr0bLOiSUGuID8pJSrdfalMmS', 'teacher'),
(13, 'DIENG', 'Astou', 'asdieng.elc@gmail.com', 'Astou DIENG', '$2y$10$dyIcDLpX9tE6F7FxlXvDuO/FRHWi0EP1v0vBgOrmF4RLShiOLElNC', 'student'),
(14, 'Dieng', 'Professeur Moustapha', 'MoustaphaDieng@I2SN.com', 'MoustaphaDieng', '$2y$10$cRdaQ5dqAw4/TfKdhhyZeuEy3J3bDwbEjjbo.8/LI.syUktsJYsQi', 'teacher'),
(15, 'Secretaire2@gmail.com', 'Secretaire2@gmail.com', 'Secretaire2@gmail.com', 'Secretaire2@gmail.com', '$2y$10$QgYkGYc40fhcMrD3WoOuxeKge6Cz44.K5GVbvKvDKXTvFGeNefjUC', 'secretary'),
(16, 'Kandji', 'Adja', 'Adja@I2SN.com', 'Adja@I2SN.com', '$2y$10$ch.T25b1Un3p.UWa62CsM.quqkQdTxzytnbxp7xJ9zgjHT96a7n8G', 'student'),
(17, 'Absence3', 'Test', 'test.absence3@example.com', 'testabsence3', 'motdepassehash', 'student'),
(18, 'AbsenceTest', 'Eleve', 'absence.eleve@example.com', 'absencetest', 'motdepassehash', 'student'),
(19, 'NDONGO', 'Dame', 'ndongodame03@gmail.com', 'DAME', '$2y$10$aCqURMyAuC83jIqFPmk9E.RXLWtmFS0.xNrm98xHQKxTg03IDOW52', 'student'),
(20, 'NDONGO', 'Modou', 'ndongomodou03@gmail.com', 'MODOU', '$2y$10$1vl6LmfkLPBwuxb5fkCIz.lJBfbXGZGT21e7wF1pBQab5Ce60ElpS', 'teacher');

-- Réinitialiser la séquence pour users
SELECT setval('users_id_seq', 20, true);

-- Insertion des filières
INSERT INTO filieres (id, nom) VALUES
(1, 'Informatique'),
(2, 'MPCI'),
(3, 'PC');

SELECT setval('filieres_id_seq', 3, true);

-- Insertion des niveaux
INSERT INTO niveaux (id, code) VALUES
(1, 'L1'),
(2, 'L2'),
(3, 'L3'),
(4, 'M1'),
(5, 'M2');

SELECT setval('niveaux_id_seq', 5, true);

-- Insertion des semestres
INSERT INTO semestres (id, nom) VALUES
(1, 'Semestre 1'),
(2, 'Semestre 2');

SELECT setval('semestres_id_seq', 2, true);

-- Insertion des annonces
INSERT INTO annonces (id, titre, contenu, date_publication, created_at) VALUES
(1, 'Ouverture du site', 'Le site est enfin disponible pour les étudiants de l''I2SN!', '2025-07-15 11:39:27.25071', '2025-07-15 11:39:27.25071'),
(2, 'Cours Java', 'C''est le début des cours en java', '2025-07-16 09:22:48.524993', '2025-07-16 09:22:48.524993'),
(3, 'Thiebo', 'Bienvenue', '2025-07-21 05:17:04.955905', '2025-07-21 05:17:04.955905');

SELECT setval('annonces_id_seq', 3, true);

-- Insertion des matières
INSERT INTO matieres (id, nom, filiere_id, niveau_id) VALUES
(1, 'Physique Mr Mbow', NULL, NULL),
(2, 'Physique Mr Dieng', NULL, NULL);

SELECT setval('matieres_id_seq', 2, true);

-- Insertion des étudiants
INSERT INTO etudiants (id, user_id, filiere_id, niveau_id) VALUES
(1, 11, 1, 1),
(2, 10, 1, 1),
(3, 13, 1, 4),
(4, 16, 1, 4),
(7, 19, 1, 1);

SELECT setval('etudiants_id_seq', 7, true);

-- Insertion des emplois du temps
INSERT INTO emplois (id, jour, filiere_id, niveau_id, creneau1, creneau2, creneau3, creneau4, semestre_id) VALUES
(1, 'lundi', 1, 1, 0, 2, 0, 0, NULL),
(2, 'mardi', 1, 2, 0, 0, 0, 0, NULL),
(3, 'lundi', 2, 1, 0, 0, 0, 0, NULL),
(4, 'lundi', 1, 4, 2, 0, 1, 0, NULL),
(5, 'mardi', 1, 4, 0, 0, 2, 0, NULL),
(6, 'mercredi', 1, 4, 0, 0, 2, 0, NULL),
(7, 'jeudi', 1, 4, 1, 1, 0, 1, NULL),
(8, 'vendredi', 1, 4, 0, 1, 0, 1, NULL),
(9, 'vendredi', 1, 1, 1, 0, 0, 0, NULL),
(10, 'Mardi', 1, 1, 0, 1, 2, 0, NULL);

SELECT setval('emplois_id_seq', 10, true);

-- Insertion des liaisons matière-filière-niveau
INSERT INTO matiere_filiere_niveau (id, matiere_id, filiere_id, niveau_id) VALUES
(1, 1, 1, 1),
(2, 1, 1, 4),
(3, 2, 1, 1),
(4, 2, 2, 1);

SELECT setval('matiere_filiere_niveau_id_seq', 4, true);

-- Insertion des messages
INSERT INTO messages (id, sender_id, receiver_filiere_id, receiver_niveau_id, titre, contenu, fichier_pdf, date_envoi, lu, expiration_date) VALUES
(1, 12, 1, 1, 'Service secret', 'faite les exercices', 'msg_68767d88e1831.pdf', '2025-07-15 12:10:48.925121', true, NULL),
(2, 12, 1, 4, 'projet', 'A rendre avant le 12 Août!!!', 'msg_68776d40c11e3.pdf', '2025-07-16 05:13:36.793304', false, NULL),
(3, 12, 1, 1, 'Test 123', 'bonjour', 'msg_6877917657ca5.pdf', '2025-07-16 07:48:06.361589', true, '2025-07-17 11:48:06'),
(4, 14, 2, 4, 'Cours physique', 'Faites les exercices', 'msg_6877b14256146.pdf', '2025-07-16 10:03:46.354643', false, '2025-07-23 14:03:46');

SELECT setval('messages_id_seq', 4, true);

-- Insertion des notes
INSERT INTO notes (id, etudiant_id, matiere_id, semestre_id, note, date_saisie) VALUES
(2, 13, 1, 1, 14.00, '2025-07-16 05:59:16.589501'),
(5, 11, 2, 1, 14.00, '2025-07-16 10:04:45.419405'),
(14, 10, 1, 1, 10.00, '2025-07-17 19:56:25.784258'),
(17, 11, 1, 1, 10.00, '2025-07-17 20:17:15.472661');

SELECT setval('notes_id_seq', 17, true);

-- Insertion des présences
INSERT INTO presences (id, etudiant_id, matiere_id, date, statut) VALUES
(1, 1, 1, '2025-07-17', 'absent'),
(2, 2, 1, '2025-07-17', 'present'),
(4, 4, 1, '2025-07-17', 'absent'),
(5, 1, 1, '2025-07-18', 'present'),
(6, 2, 1, '2025-07-18', 'absent'),
(8, 4, 1, '2025-07-18', 'absent'),
(9, 1, 1, '2025-07-19', 'absent'),
(10, 3, 1, '2025-07-18', 'present'),
(17, 3, 1, '2025-07-21', 'present'),
(18, 4, 1, '2025-07-21', 'absent');

SELECT setval('presences_id_seq', 20, true);

-- Insertion des associations professeurs-matières
INSERT INTO prof_matieres (id, professeur_id, matiere_id) VALUES
(3, 14, 2),
(5, 12, 1),
(6, 20, 1);

SELECT setval('prof_matieres_id_seq', 6, true);

-- Afficher un message de confirmation
DO $$
BEGIN
    RAISE NOTICE 'Base de données I2SN School créée avec succès!';
    RAISE NOTICE 'Statistiques:';
    RAISE NOTICE '- % utilisateurs', (SELECT COUNT(*) FROM users);
    RAISE NOTICE '- % étudiants', (SELECT COUNT(*) FROM etudiants);
    RAISE NOTICE '- % filières', (SELECT COUNT(*) FROM filieres);
    RAISE NOTICE '- % niveaux', (SELECT COUNT(*) FROM niveaux);
    RAISE NOTICE '- % matières', (SELECT COUNT(*) FROM matieres);
    RAISE NOTICE '- % annonces', (SELECT COUNT(*) FROM annonces);
END $$;
