<?php

namespace app\models;

use PDO;

final class InscriptionModel
{
    public const TRIS = [
        'recentes' => 'i.anne_academique DESC, c.libelle, e.nom, e.prenom, e.matricule',
        'etudiant' => 'e.nom, e.prenom, e.matricule, i.anne_academique DESC',
        'matricule' => 'e.matricule, i.anne_academique DESC',
        'classe' => 'c.libelle, i.anne_academique DESC, e.nom, e.prenom, e.matricule',
        'annee' => 'i.anne_academique, c.libelle, e.nom, e.prenom, e.matricule',
    ];
    public const STATUTS = [
        'brouillon' => 'Brouillon',
        'validee' => 'Validée',
        'cloturee' => 'Clôturée',
        'annulee' => 'Annulée',
    ];
    public const TRANSITIONS = [
        'brouillon' => ['validee', 'annulee'],
        'validee' => ['cloturee', 'annulee'],
        'cloturee' => [],
        'annulee' => ['brouillon'],
    ];

    public function __construct(private PDO $db)
    {
    }

    public function lister(?int $classe, ?string $annee, int $limite = 25, int $offset = 0, string $tri = 'recentes', ?string $statut = null): array
    {
        $ordre = self::TRIS[$tri] ?? self::TRIS['recentes'];
        $sql = 'SELECT i.id_inscription, i.statut, e.matricule, e.nom, e.prenom, c.libelle,
                       i.anne_academique AS annee_academique
                FROM inscription i
                JOIN etudiant e ON e.id_etudiant = i.id_etudiant
                JOIN classe c ON c.id_classe = i.id_classe
                WHERE (:classe IS NULL OR i.id_classe = :classe)
                  AND (:annee IS NULL OR i.anne_academique = :annee)
                  AND (:statut IS NULL OR i.statut = :statut)
                ORDER BY ' . $ordre . ', i.id_inscription
                LIMIT :limite OFFSET :offset';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':classe', $classe, $classe === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':annee', $annee, $annee === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':statut', $statut, $statut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(?int $classe, ?string $annee, ?string $statut = null): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM inscription
             WHERE (:classe IS NULL OR id_classe = :classe)
               AND (:annee IS NULL OR anne_academique = :annee)
               AND (:statut IS NULL OR statut = :statut)'
        );
        $statement->bindValue(':classe', $classe, $classe === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':annee', $annee, $annee === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':statut', $statut, $statut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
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

    public function etudiants(): array
    {
        return $this->db->query('SELECT id_etudiant, matricule, nom, prenom FROM etudiant ORDER BY nom, prenom, matricule')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function creer(int $etudiant, int $classe, string $annee, bool $brouillon = false): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO inscription (id_etudiant, id_classe, anne_academique, statut)
             VALUES (:etudiant, :classe, :annee, :statut)
             ON CONFLICT (id_etudiant, anne_academique) DO NOTHING'
        );
        $statement->execute(['etudiant' => $etudiant, 'classe' => $classe, 'annee' => $annee,
            'statut' => $brouillon ? 'brouillon' : 'validee']);

        return $statement->rowCount() === 1;
    }

    public function changerStatut(int $id, string $actuel, string $suivant): bool
    {
        if (!in_array($suivant, self::TRANSITIONS[$actuel] ?? [], true)) {
            return false;
        }
        $requete = $this->db->prepare(
            "UPDATE inscription SET statut = :suivant
             WHERE id_inscription = :id AND statut = :actuel
               AND (:suivant <> 'annulee' OR NOT EXISTS (SELECT 1 FROM note WHERE id_inscription = :id))"
        );
        $requete->execute(['suivant' => $suivant, 'id' => $id, 'actuel' => $actuel]);
        return $requete->rowCount() === 1;
    }

    public function trouver(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT i.id_etudiant, i.id_classe, i.anne_academique, i.statut, e.nom, e.prenom, c.libelle
             FROM inscription i
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             WHERE i.id_inscription = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function modifier(int $id, int $etudiant, int $classe, string $annee): bool
    {
        $statement = $this->db->prepare(
            'UPDATE inscription
             SET id_etudiant = :etudiant, id_classe = :classe, anne_academique = :annee
             WHERE id_inscription = :id'
        );
        $statement->execute(['id' => $id, 'etudiant' => $etudiant, 'classe' => $classe, 'annee' => $annee]);

        return $statement->rowCount() === 1;
    }

    public function supprimer(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM inscription WHERE id_inscription = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
