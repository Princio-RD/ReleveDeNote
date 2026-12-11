PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

UPDATE utilisateur AS u
SET email = u.nom_utilisateur || '@scolaris.test'
WHERE u.nom_utilisateur IN ('admin', 'etudiant1', 'etudiant2', 'etudiant3', 'enseignant',
                           'iavo_admin', 'iavo_etudiant1', 'iavo_etudiant2', 'iavo_enseignant')
  AND trim(u.email) = ''
  AND NOT EXISTS (
      SELECT 1 FROM utilisateur autre
      WHERE lower(trim(autre.email)) = u.nom_utilisateur || '@scolaris.test'
        AND autre.id_utilisateur <> u.id_utilisateur
  );

COMMIT;
