CREATE TABLE IF NOT EXISTS audit_log (
    id_evenement INTEGER PRIMARY KEY AUTOINCREMENT,
    date_utc TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    action TEXT NOT NULL CHECK (action IN ('connexion_echouee', 'archivage', 'restauration', 'suppression', 'changement_role')),
    id_acteur INTEGER,
    type_cible TEXT,
    id_cible INTEGER,
    ancien_role TEXT CHECK (ancien_role IN ('ADMIN', 'ENSEIGNANT', 'ETUDIANT')),
    nouveau_role TEXT CHECK (nouveau_role IN ('ADMIN', 'ENSEIGNANT', 'ETUDIANT'))
);

CREATE INDEX IF NOT EXISTS audit_log_date ON audit_log (date_utc DESC, id_evenement DESC);
