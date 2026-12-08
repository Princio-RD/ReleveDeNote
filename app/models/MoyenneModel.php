<?php

namespace app\models;

use PDO;

final class MoyenneModel
{
    public function __construct(private PDO $db)
    {
    }

    public function parMatiere(int $inscription): array
    {
        $statement = $this->db->prepare(
            'SELECT ms.id_matiere_semestre, s.id_semestre, s.libelle AS semestre,
                    m.libelle AS matiere, ms.coefficient, AVG(n.note) AS moyenne
             FROM inscription i
             JOIN semestre s ON s.annee_academique = i.anne_academique
             JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             LEFT JOIN note n ON n.id_matiere_semestre = ms.id_matiere_semestre
                             AND n.id_inscription = i.id_inscription
             WHERE i.id_inscription = :inscription
             GROUP BY ms.id_matiere_semestre, s.id_semestre, s.libelle, m.libelle, ms.coefficient
             ORDER BY s.id_semestre, m.libelle, ms.id_matiere_semestre'
        );
        $statement->execute(['inscription' => $inscription]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
