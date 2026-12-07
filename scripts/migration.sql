

ALTER TABLE inscription
    ADD CONSTRAINT fk_inscription_classe
    FOREIGN KEY (id_classe)
    REFERENCES classe(id_classe);

ALTER TABLE inscription
    ADD CONSTRAINT fk_inscription_etudiant
    FOREIGN KEY (id_etudiant)
    REFERENCES etudiant(id_etudiant);

---

ALTER TABLE matiere_semestre
    ADD CONSTRAINT fk_matiere_semestre_semestre
    FOREIGN KEY (id_semestre)
    REFERENCES semestre(id_semestre);

ALTER TABLE matiere_semestre
    ADD CONSTRAINT fk_matiere_semestre_matiere
    FOREIGN KEY (id_matiere)
    REFERENCES matiere(id_matiere);

ALTER TABLE matiere_semestre
    ADD CONSTRAINT fk_matiere_semestre_unique
    UNIQUE (id_matiere, id_semestre);

ALTER TABLE matiere_semestre
ADD CONSTRAINT coefficient_positive
CHECK (coefficient > 0);

---

ALTER TABLE note 
    ADD CONSTRAINT fk_note_positive
    CHECK (note >= 0 AND note <= 20);

ALTER TABLE note 
    ADD CONSTRAINT fk_note_inscription
    FOREIGN KEY (id_inscription)
    REFERENCES inscription(id_inscription);

ALTER TABLE note 
    ADD CONSTRAINT fk_note_matiere_semestre
    FOREIGN KEY (id_matiere_semestre)
    REFERENCES matiere_semestre(id_matiere_semestre);


ALTER TABLE utilisateur
    ADD CONSTRAINT fk_utilisateur_unique
    UNIQUE (nom_utilisateur);
