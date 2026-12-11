
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS etudiant (
    id_etudiant INTEGER PRIMARY KEY AUTOINCREMENT,
    matricule TEXT NOT NULL UNIQUE,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    date_naissance DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS classe (
    id_classe INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS matiere (
    id_matiere INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS inscription (
    id_inscription INTEGER PRIMARY KEY AUTOINCREMENT,
    id_etudiant INTEGER NOT NULL,
    id_classe INTEGER NOT NULL,
    anne_academique TEXT NOT NULL,
    statut TEXT NOT NULL DEFAULT 'validee' CHECK (statut IN ('brouillon', 'validee', 'cloturee', 'annulee')),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (id_classe)
        REFERENCES classe(id_classe),

    FOREIGN KEY (id_etudiant)
        REFERENCES etudiant(id_etudiant),

    UNIQUE (id_etudiant, anne_academique)
);

CREATE TABLE IF NOT EXISTS semestre (
    id_semestre INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL,
    annee_academique TEXT NOT NULL,
    UNIQUE (libelle, annee_academique)
);

CREATE TABLE IF NOT EXISTS matiere_semestre (
    id_matiere_semestre INTEGER PRIMARY KEY AUTOINCREMENT,
    id_matiere INTEGER NOT NULL,
    id_semestre INTEGER NOT NULL,
    coefficient DECIMAL(10,2) NOT NULL CHECK (coefficient > 0),

    FOREIGN KEY (id_semestre)
        REFERENCES semestre(id_semestre),

    FOREIGN KEY (id_matiere)
        REFERENCES matiere(id_matiere),

    UNIQUE (id_matiere, id_semestre)
);

CREATE TABLE IF NOT EXISTS note (
    id_note INTEGER PRIMARY KEY AUTOINCREMENT,
    id_inscription INTEGER NOT NULL,
    id_matiere_semestre INTEGER NOT NULL,
    note DECIMAL(10,2) NOT NULL CHECK (note >= 0 AND note <= 20),
    date_evaluation DATE NOT NULL,
    type_evaluation TEXT NOT NULL,
    deleted_at TEXT,
    coefficient_saisi REAL CHECK (coefficient_saisi > 0),

    FOREIGN KEY (id_inscription)
        REFERENCES inscription(id_inscription),

    FOREIGN KEY (id_matiere_semestre)
        REFERENCES matiere_semestre(id_matiere_semestre)
);

CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_utilisateur TEXT NOT NULL UNIQUE,
    mdp TEXT NOT NULL,
    nom_affiche TEXT NOT NULL DEFAULT '',
    email TEXT NOT NULL DEFAULT '',
    id_etudiant INTEGER UNIQUE,
    role TEXT NOT NULL DEFAULT 'ETUDIANT'
        CHECK (role IN ('ADMIN', 'ETUDIANT','ENSEIGNANT')),
    email_verified_at TEXT,
    pending_email TEXT,
    email_verification_token_hash TEXT,
    email_verification_expires_at INTEGER,
    email_verification_last_sent_at INTEGER,

    FOREIGN KEY (id_etudiant)
        REFERENCES etudiant(id_etudiant)
);

