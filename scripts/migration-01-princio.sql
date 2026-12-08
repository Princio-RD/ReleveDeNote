PRAGMA foreign_keys = OFF;
BEGIN IMMEDIATE;

CREATE TABLE semestre_new (
    id_semestre INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL,
    annee_academique TEXT NOT NULL,
    UNIQUE (libelle, annee_academique)
);
INSERT INTO semestre_new (id_semestre, libelle, annee_academique)
SELECT id_semestre, libelle, annee_academique FROM semestre;
DROP TABLE semestre;
ALTER TABLE semestre_new RENAME TO semestre;

CREATE TABLE note_new (
    id_note INTEGER PRIMARY KEY AUTOINCREMENT,
    id_inscription INTEGER NOT NULL,
    id_matiere_semestre INTEGER NOT NULL,
    note DECIMAL(10,2) NOT NULL CHECK (note >= 0 AND note <= 20),
    date_evaluation DATE NOT NULL,
    type_evaluation TEXT NOT NULL,
    FOREIGN KEY (id_inscription) REFERENCES inscription(id_inscription),
    FOREIGN KEY (id_matiere_semestre) REFERENCES matiere_semestre(id_matiere_semestre)
);
INSERT INTO note_new
    (id_note, id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation)
SELECT id_note, id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation
FROM note;
DROP TABLE note;
ALTER TABLE note_new RENAME TO note;

CREATE TABLE utilisateur_new (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_utilisateur TEXT NOT NULL UNIQUE,
    mdp TEXT NOT NULL,
    id_etudiant INTEGER UNIQUE,
    role TEXT NOT NULL DEFAULT 'ETUDIANT'
        CHECK (role IN ('ADMIN', 'ETUDIANT', 'ENSEIGNANT')),
    id_enseignant INTEGER UNIQUE,
    FOREIGN KEY (id_etudiant) REFERENCES etudiant(id_etudiant),
    FOREIGN KEY (id_enseignant) REFERENCES enseignant(id_enseignant)
);
INSERT INTO utilisateur_new
    (id_utilisateur, nom_utilisateur, mdp, id_etudiant, role, id_enseignant)
SELECT id_utilisateur, nom_utilisateur, mdp, id_etudiant, role,
       id_enseignant
FROM utilisateur;
DROP TABLE utilisateur;
ALTER TABLE utilisateur_new RENAME TO utilisateur;

COMMIT;
PRAGMA foreign_keys = ON;
