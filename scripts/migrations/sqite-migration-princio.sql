ALTER TABLE classe 
    ADD COLUMN nbr_etudiant INTEGER
    CHECK (nbr_etudiant >=0 );
