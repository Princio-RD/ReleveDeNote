
PRAGMA foreign_keys = ON;

CREATE TABLE enseignant (
    id_enseignant INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    description TEXT,
    adresse TEXT,
);

ALTER TABLE matiere_semestre ADD COLUMN id_enseignant INTEGER
    REFERENCES enseignant(id_enseignant) ON DELETE SET NULL;

ALTER TABLE utilisateur ADD COLUMN id_enseignant INTEGER
    REFERENCES enseignant(id_enseignant) ON DELETE SET NULL;

CREATE INDEX idx_note_enseignant ON note(id_enseignant);
