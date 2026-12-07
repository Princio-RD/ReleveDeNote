<?php

namespace app\models;

use PDO;

final class NoteModel
{
    public function __construct(private PDO $db)
    {
    }

    public function lister(): array
    {
        return $this->db->query(
            'SELECT e.matricule, e.nom, e.prenom, c.libelle AS classe,
                    i.anne_academique AS annee, m.libelle AS matiere, s.libelle AS semestre,
                    n.note, n.date_evaluation, n.type_evaluation
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             ORDER BY n.date_evaluation DESC, n.id_note DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
