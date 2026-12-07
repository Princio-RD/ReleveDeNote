ALTER TABLE classe 
    ADD CONSTRAINT fk_classe_unique
    UNIQUE (libelle);


ALTER TABLE matiere 
    ADD CONSTRAINT fk_matier_unique
    UNIQUE (libelle);