PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT OR IGNORE INTO etudiant (id_etudiant, matricule, nom, prenom, date_naissance) VALUES
    (101, 'PRIN001', 'Andria', 'Nomena', '2004-03-15'),
    (102, 'PRIN002', 'Raharison', 'Lova', '2003-08-20');

INSERT OR IGNORE INTO classe (id_classe, libelle) VALUES
    (101, 'Licence 3 Informatique');

INSERT OR IGNORE INTO matiere (id_matiere, libelle) VALUES
    (101, 'Algorithmique'),
    (102, 'Architecture des réseaux');

INSERT OR IGNORE INTO semestre (id_semestre, libelle, annee_academique) VALUES
    (101, 'Semestre 1', '2026-2027'),
    (102, 'Semestre 2', '2026-2027');

INSERT OR IGNORE INTO enseignant (id_enseignant, nom, prenom, description) VALUES
    (101, 'Rakotomalala', 'Tiana', 'Enseignant fictif Princio');

INSERT OR IGNORE INTO matiere_semestre
    (id_matiere_semestre, id_matiere, id_semestre, coefficient, id_enseignant) VALUES
    (101, 101, 101, 2, 101),
    (102, 102, 101, 1, NULL);

COMMIT;
