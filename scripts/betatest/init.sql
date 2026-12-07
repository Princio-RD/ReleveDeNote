CREATE DATABASE university
WITH ENCODING = 'UTF8';

\c university;

CREATE TABLE IF NOT EXISTS etudiant (
    id_etudiant SERIAL PRIMARY KEY,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    date_naissance DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS classe (
    id_classe SERIAL PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS matiere (
    id_matiere SERIAL PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS inscription (
    id_inscription SERIAL PRIMARY KEY,
    id_etudiant INT NOT NULL,
    id_classe INT NOT NULL,
    annee_academique VARCHAR(9) NOT NULL
);

CREATE TABLE IF NOT EXISTS semestre (
    id_semestre SERIAL PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL,
    annee_academique VARCHAR(9) NOT NULL
);

CREATE TABLE IF NOT EXISTS matiere_semestre (
    id_matiere_semestre SERIAL PRIMARY KEY,
    id_matiere INT NOT NULL,
    id_semestre INT NOT NULL,
    coefficient DECIMAL(5,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS note (
    id_note SERIAL PRIMARY KEY,
    id_inscription INT NOT NULL,
    id_matiere_semestre INT NOT NULL,
    note DECIMAL(5,2) NOT NULL,
    date_evaluation DATE NOT NULL,
    type_evaluation VARCHAR(50) NOT NULL
);


CREATE TABLE IF NOT EXISTS utilisateur (
    id_utilisateur SERIAL PRIMARY KEY,
    nom_utilisateur VARCHAR(50) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL CHECK (role IN ('ADMIN', 'ETUDIANT')) DEFAULT 'ETUDIANT',
    id_etudiant SERIAL UNIQUE REFERENCES etudiant(id_etudiant),
);



