-- Jeu de démonstration SQLite.
-- À exécuter après sqlit-init.sql et les migrations Iavo et Princio.
--

-- Les données peuvent être rejouées sans dupliquer les enregistrements.

-- Comptes de démonstration :
--   admin / Admin2026!
--   etudiant1 / Etudiant2026!
--   etudiant2 / Etudiant2026!
--   etudiant3 / Etudiant2026!
--   enseignant / Enseignant2026!
--
PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

INSERT OR IGNORE INTO classe (libelle, nbr_etudiant) VALUES
    ('L3 Informatique', 8),
    ('L2 Informatique', 6);

UPDATE classe SET nbr_etudiant = 8 WHERE libelle = 'L3 Informatique' AND nbr_etudiant IS NULL;
UPDATE classe SET nbr_etudiant = 6 WHERE libelle = 'L2 Informatique' AND nbr_etudiant IS NULL;

INSERT OR IGNORE INTO matiere (libelle) VALUES
    ('Algorithmique'),
    ('Bases de données'),
    ('Développement web'),
    ('Réseaux');

INSERT OR IGNORE INTO semestre (libelle, annee_academique) VALUES
    ('S1', '2026-2027'),
    ('S2', '2026-2027');

INSERT INTO etudiant (matricule, nom, prenom, date_naissance)
SELECT 'TEST001', 'Rakoto', 'Mia', '2003-05-12'
WHERE NOT EXISTS (SELECT 1 FROM etudiant WHERE matricule = 'TEST001');

INSERT INTO etudiant (matricule, nom, prenom, date_naissance)
SELECT 'TEST002', 'Rabe', 'Tiana', '2004-02-18'
WHERE NOT EXISTS (SELECT 1 FROM etudiant WHERE matricule = 'TEST002');

INSERT INTO etudiant (matricule, nom, prenom, date_naissance)
SELECT 'TEST003', 'Rangita', 'Lova', '2005-03-11'
WHERE NOT EXISTS (SELECT 1 FROM etudiant WHERE matricule = 'TEST003');

INSERT INTO etudiant (matricule, nom, prenom, date_naissance)
SELECT 'TEST004', 'Andria', 'Hery', '2003-09-24'
WHERE NOT EXISTS (SELECT 1 FROM etudiant WHERE matricule = 'TEST004');

INSERT INTO etudiant (matricule, nom, prenom, date_naissance)
SELECT 'TEST005', 'Rakotoarisoa', 'Nina', '2004-12-06'
WHERE NOT EXISTS (SELECT 1 FROM etudiant WHERE matricule = 'TEST005');

INSERT INTO enseignant (nom, prenom, description)
SELECT 'Rasoa', 'Hery', 'Enseignant de démonstration'
WHERE NOT EXISTS (
    SELECT 1 FROM enseignant WHERE nom = 'Rasoa' AND prenom = 'Hery'
);

INSERT INTO matiere_semestre (id_matiere, id_semestre, coefficient, id_enseignant)
SELECT m.id_matiere, s.id_semestre, 2.0, e.id_enseignant
FROM matiere m
JOIN semestre s ON s.libelle = 'S1' AND s.annee_academique = '2026-2027'
JOIN enseignant e ON e.nom = 'Rasoa' AND e.prenom = 'Hery'
WHERE m.libelle = 'Algorithmique'
  AND NOT EXISTS (
      SELECT 1 FROM matiere_semestre ms
      WHERE ms.id_matiere = m.id_matiere AND ms.id_semestre = s.id_semestre
  );

INSERT INTO matiere_semestre (id_matiere, id_semestre, coefficient)
SELECT m.id_matiere, s.id_semestre, 3.0
FROM matiere m
JOIN semestre s ON s.libelle = 'S1' AND s.annee_academique = '2026-2027'
WHERE m.libelle = 'Bases de données'
  AND NOT EXISTS (
      SELECT 1 FROM matiere_semestre ms
      WHERE ms.id_matiere = m.id_matiere AND ms.id_semestre = s.id_semestre
  );

INSERT INTO matiere_semestre (id_matiere, id_semestre, coefficient)
SELECT m.id_matiere, s.id_semestre, 2.0
FROM matiere m
JOIN semestre s ON s.libelle = 'S1' AND s.annee_academique = '2026-2027'
WHERE m.libelle = 'Développement web'
  AND NOT EXISTS (
      SELECT 1 FROM matiere_semestre ms
      WHERE ms.id_matiere = m.id_matiere AND ms.id_semestre = s.id_semestre
  );

INSERT INTO matiere_semestre (id_matiere, id_semestre, coefficient, id_enseignant)
SELECT m.id_matiere, s.id_semestre, 2.0, e.id_enseignant
FROM matiere m
JOIN semestre s ON s.libelle = 'S2' AND s.annee_academique = '2026-2027'
JOIN enseignant e ON e.nom = 'Rasoa' AND e.prenom = 'Hery'
WHERE m.libelle = 'Réseaux'
  AND NOT EXISTS (
      SELECT 1 FROM matiere_semestre ms
      WHERE ms.id_matiere = m.id_matiere AND ms.id_semestre = s.id_semestre
  );

INSERT INTO inscription (id_etudiant, id_classe, anne_academique, date_creation)
SELECT e.id_etudiant, c.id_classe, '2026-2027', CURRENT_TIMESTAMP
FROM etudiant e
JOIN classe c ON c.libelle = 'L3 Informatique'
WHERE e.matricule IN ('TEST001', 'TEST002', 'TEST003')
  AND NOT EXISTS (
      SELECT 1 FROM inscription i
      WHERE i.id_etudiant = e.id_etudiant AND i.anne_academique = '2026-2027'
  );

INSERT INTO inscription (id_etudiant, id_classe, anne_academique, date_creation)
SELECT e.id_etudiant, c.id_classe, '2026-2027', CURRENT_TIMESTAMP
FROM etudiant e
JOIN classe c ON c.libelle = 'L2 Informatique'
WHERE e.matricule IN ('TEST004', 'TEST005')
  AND NOT EXISTS (
      SELECT 1 FROM inscription i
      WHERE i.id_etudiant = e.id_etudiant AND i.anne_academique = '2026-2027'
  );

-- Hash généré avec password_hash() pour Admin2026!
INSERT OR IGNORE INTO utilisateur (nom_utilisateur, mdp, role)
VALUES ('admin', '$2y$12$JXJ.8VhYUxWwUTQC12uTeOMmlBbuf7GU4lysRo5JKRlEoJtdI.l7G', 'ADMIN');

-- Hash généré avec password_hash() pour Etudiant2026!
INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant)
SELECT 'etudiant1', '$2y$12$RxoFHRgsixutsl2rwSJ99.QBzXmmqnC0wjxGAwDknj3MeiDpq3jXW',
       'ETUDIANT', e.id_etudiant
FROM etudiant e
WHERE e.matricule = 'TEST001'
  AND NOT EXISTS (SELECT 1 FROM utilisateur WHERE nom_utilisateur = 'etudiant1');

INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant)
SELECT 'etudiant2', '$2y$12$RxoFHRgsixutsl2rwSJ99.QBzXmmqnC0wjxGAwDknj3MeiDpq3jXW',
       'ETUDIANT', e.id_etudiant
FROM etudiant e
WHERE e.matricule = 'TEST002'
  AND NOT EXISTS (SELECT 1 FROM utilisateur WHERE nom_utilisateur = 'etudiant2');

INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant)
SELECT 'etudiant3', '$2y$12$RxoFHRgsixutsl2rwSJ99.QBzXmmqnC0wjxGAwDknj3MeiDpq3jXW',
       'ETUDIANT', e.id_etudiant
FROM etudiant e
WHERE e.matricule = 'TEST003'
  AND NOT EXISTS (SELECT 1 FROM utilisateur WHERE nom_utilisateur = 'etudiant3');

-- Hash généré avec password_hash() pour Enseignant2026!
INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_enseignant)
SELECT 'enseignant', '$2y$12$lZTbq3Q7CQLBi8Z4abEKMOST1tSzao14j0XzEy/6UTV98gdcRt3KO',
       'ENSEIGNANT', e.id_enseignant
FROM enseignant e
WHERE e.nom = 'Rasoa' AND e.prenom = 'Hery'
  AND NOT EXISTS (SELECT 1 FROM utilisateur WHERE nom_utilisateur = 'enseignant');

INSERT INTO note (id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation)
SELECT i.id_inscription, ms.id_matiere_semestre, n.note, n.date_evaluation, n.type_evaluation
FROM (
    SELECT 'TEST001' AS matricule, 'Algorithmique' AS matiere, 'S1' AS semestre,
           14.0 AS note, '2026-11-12' AS date_evaluation, 'Devoir' AS type_evaluation
    UNION ALL SELECT 'TEST001', 'Algorithmique', 'S1', 16.0, '2026-12-01', 'Examen'
    UNION ALL SELECT 'TEST001', 'Bases de données', 'S1', 12.0, '2026-12-03', 'Examen'
    UNION ALL SELECT 'TEST001', 'Développement web', 'S1', 17.0, '2026-12-05', 'Projet'
    UNION ALL SELECT 'TEST002', 'Algorithmique', 'S1', 8.0, '2026-12-01', 'Examen'
    UNION ALL SELECT 'TEST002', 'Bases de données', 'S1', 11.0, '2026-12-03', 'Examen'
    UNION ALL SELECT 'TEST002', 'Développement web', 'S1', 13.0, '2026-12-05', 'Projet'
    UNION ALL SELECT 'TEST003', 'Algorithmique', 'S1', 10.0, '2026-12-01', 'Examen'
    UNION ALL SELECT 'TEST003', 'Bases de données', 'S1', 9.0, '2026-12-03', 'Examen'
    UNION ALL SELECT 'TEST003', 'Développement web', 'S1', 12.0, '2026-12-05', 'Projet'
    UNION ALL SELECT 'TEST004', 'Algorithmique', 'S1', 15.0, '2026-12-01', 'Examen'
    UNION ALL SELECT 'TEST004', 'Bases de données', 'S1', 14.0, '2026-12-03', 'Examen'
    UNION ALL SELECT 'TEST005', 'Algorithmique', 'S1', 7.0, '2026-12-01', 'Examen'
    UNION ALL SELECT 'TEST005', 'Bases de données', 'S1', 8.0, '2026-12-03', 'Examen'
) n
JOIN etudiant e ON e.matricule = n.matricule
JOIN inscription i ON i.id_etudiant = e.id_etudiant AND i.anne_academique = '2026-2027'
JOIN matiere m ON m.libelle = n.matiere
JOIN semestre s ON s.libelle = n.semestre AND s.annee_academique = '2026-2027'
JOIN matiere_semestre ms ON ms.id_matiere = m.id_matiere AND ms.id_semestre = s.id_semestre
WHERE NOT EXISTS (
    SELECT 1 FROM note existante
    WHERE existante.id_inscription = i.id_inscription
      AND existante.id_matiere_semestre = ms.id_matiere_semestre
      AND existante.date_evaluation = n.date_evaluation
      AND existante.type_evaluation = n.type_evaluation
);

COMMIT;
