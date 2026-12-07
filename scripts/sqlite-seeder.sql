PRAGMA foreign_keys = ON;

-- Compte administrateur de démonstration
--   identifiant : admin
--   mot de passe : Admin2026!
-- Le mot de passe est stocké haché avec password_hash() (bcrypt).
INSERT OR IGNORE INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant)
VALUES (
    'admin',
    '$2y$12$JXJ.8VhYUxWwUTQC12uTeOMmlBbuf7GU4lysRo5JKRlEoJtdI.l7G',
    'ADMIN',
    NULL
);
