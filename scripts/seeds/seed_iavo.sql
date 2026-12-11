-- Base de test neuve, après sqlit-init.sql et les migrations Iavo et Princio.
-- Mot de passe commun aux comptes fictifs : Iavo-Test-2026!
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT INTO classe (id_classe, libelle, nbr_etudiant) VALUES (1, 'L3 Informatique', 7);

INSERT INTO etudiant (id_etudiant, matricule, nom, prenom, date_naissance) VALUES
    (1, 'IAVO001', 'Rakoto', 'Mia', '2003-05-12'),
    (2, 'IAVO002', 'Rabe', 'Tiana', '2004-02-18'),
    (3, 'IAVO00', 'Rangita', 'Tiana', '2005-03-11');

INSERT INTO inscription (id_inscription, id_etudiant, id_classe, anne_academique, date_creation) VALUES
    (1, 1, 1, '2026-2027', CURRENT_TIMESTAMP),
    (2, 2, 1, '2026-2027', CURRENT_TIMESTAMP);

INSERT INTO matiere (id_matiere, libelle) VALUES
    (1, 'Développement web'),
    (2, 'Bases de données');

INSERT INTO semestre (id_semestre, libelle, annee_academique) VALUES
    (1, 'S1', '2026-2027'),
    (2, 'S2', '2026-2027');

INSERT INTO enseignant (id_enseignant, nom, prenom, description) VALUES
    (1, 'Rasoa', 'Hery', 'Enseignant de développement web');

INSERT INTO matiere_semestre (id_matiere_semestre, id_matiere, id_semestre, coefficient, id_enseignant) VALUES
    (1, 1, 1, 2, 1),
    (2, 2, 1, 1, NULL),
    (3, 1, 2, 2, 1),
    (4, 2, 2, 1, NULL);

INSERT INTO note (id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation) VALUES
    (1, 1, 14, '2026-11-12', 'Devoir'),
    (1, 1, 16, '2026-12-01', 'Examen'),
    (1, 2, 12, '2026-12-03', 'Examen'),
    (2, 1, 8, '2026-12-01', 'Examen'),
    (2, 2, 8, '2026-12-03', 'Examen'),
    (1, 3, 16, '2027-04-15', 'Examen'),
    (1, 4, 13, '2027-04-19', 'Examen'),
    (2, 3, 10, '2027-04-15', 'Examen'),
    (2, 4, 7, '2027-04-19', 'Examen');

INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant, id_enseignant) VALUES
    ('iavo_admin', '$2y$10$Ze3j1rncuyyvthIjtPa40eUFsFXsl728T04kdpkQeQzacv5QIVXay', 'ADMIN', NULL, NULL),
    ('iavo_etudiant1', '$2y$10$Ze3j1rncuyyvthIjtPa40eUFsFXsl728T04kdpkQeQzacv5QIVXay', 'ETUDIANT', 1, NULL),
    ('iavo_etudiant2', '$2y$10$Ze3j1rncuyyvthIjtPa40eUFsFXsl728T04kdpkQeQzacv5QIVXay', 'ETUDIANT', 2, NULL),
    ('iavo_enseignant', '$2y$10$Ze3j1rncuyyvthIjtPa40eUFsFXsl728T04kdpkQeQzacv5QIVXay', 'ENSEIGNANT', NULL, 1);

UPDATE note SET coefficient_saisi = (
    SELECT coefficient FROM matiere_semestre WHERE id_matiere_semestre = note.id_matiere_semestre
);

COMMIT;
