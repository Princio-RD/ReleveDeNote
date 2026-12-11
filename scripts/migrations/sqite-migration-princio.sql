ALTER TABLE classe 
    ADD COLUMN nbr_etudiant INTEGER
    CHECK (nbr_etudiant >=0 );

CREATE TABLE IF NOT EXISTS historique_inscription (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_inscription INTEGER NOT NULL,
    ancien_statut TEXT CHECK (ancien_statut IS NULL OR ancien_statut IN ('brouillon', 'validee', 'cloturee', 'annulee')),
    nouveau_statut TEXT NOT NULL CHECK (nouveau_statut IN ('brouillon', 'validee', 'cloturee', 'annulee')),
    moyenne REAL CHECK (moyenne IS NULL OR moyenne BETWEEN 0 AND 20),
    id_utilisateur INTEGER,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_inscription)
        REFERENCES inscription(id_inscription) ON DELETE CASCADE,
    FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_historique_inscription_date
    ON historique_inscription (id_inscription, date_changement, id_historique);
