<?php

namespace app\models;

use PDO;

final class InscriptionModel
{
    public function __construct(private PDO $db)
    {
    }

    public function lister(?int $classe, ?string $annee): array
    {
        $sql = 'SELECT e.matricule, e.nom, e.prenom, c.libelle,
                       i.anne_academique AS annee_academique
                FROM inscription i
                JOIN etudiant e ON e.id_etudiant = i.id_etudiant
                JOIN classe c ON c.id_classe = i.id_classe
                WHERE (:classe IS NULL OR i.id_classe = :classe)
                  AND (:annee IS NULL OR i.anne_academique = :annee)
                ORDER BY i.anne_academique DESC, c.libelle, e.nom, e.prenom, e.matricule';
        $statement = $this->db->prepare($sql);
        $statement->execute(['classe' => $classe, 'annee' => $annee]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function classes(): array
    {
        return $this->db->query('SELECT id_classe, libelle FROM classe ORDER BY libelle')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function annees(): array
    {
        return $this->db->query('SELECT DISTINCT anne_academique FROM inscription ORDER BY anne_academique DESC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }
}
