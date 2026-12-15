<?php

namespace app\models;

use PDO;

final class InscriptionModel
{
    public const DELAI_BROUILLON_RETARD = 7;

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

    /** @return array<string, string> */
    public static function valider(array $donnees): array
    {
        $erreurs = [];
        foreach (['id_etudiant', 'id_classe'] as $champ) {
            $identifiant = $donnees[$champ] ?? null;
            if (!is_int($identifiant) || $identifiant < 1) {
                $erreurs[$champ] = 'entier positif attendu';
            }
        }

        $annee = $donnees['annee_academique'] ?? null;
        if (!is_string($annee) || !preg_match('/^\d{4}-\d{4}$/D', $annee)
            || (int) substr($annee, 5) !== (int) substr($annee, 0, 4) + 1) {
            $erreurs['annee_academique'] = 'deux années consécutives attendues au format AAAA-AAAA';
        }

        if (array_key_exists('brouillon', $donnees) && !is_bool($donnees['brouillon'])) {
            $erreurs['brouillon'] = 'booléen attendu';
        }

        return $erreurs;
    }

    public static function lister(
        ?int $classe = null,
        ?string $annee = null,
        int $limite = 25,
        int $offset = 0,
        string $tri = 'recentes',
        ?string $statut = null,
        bool $retard = false
    ): array
    {
        $ordre = self::TRIS[$tri] ?? self::TRIS['recentes'];
        $sql = 'SELECT i.id_inscription, i.id_classe, i.statut, i.date_creation, e.matricule, e.nom, e.prenom, c.libelle,
                       i.anne_academique AS annee_academique
                FROM inscription i
                JOIN etudiant e ON e.id_etudiant = i.id_etudiant
                JOIN classe c ON c.id_classe = i.id_classe
                WHERE (:classe IS NULL OR i.id_classe = :classe)
                  AND (:annee IS NULL OR i.anne_academique = :annee)
                  AND (:statut IS NULL OR i.statut = :statut)
                  AND (:retard = 0 OR (i.statut = \'brouillon\'
                       AND datetime(i.date_creation) <= datetime(\'now\', :age)))
                ORDER BY ' . $ordre . ', i.id_inscription
                LIMIT :limite OFFSET :offset';
        $statement = \db()->prepare($sql);
        $statement->bindValue(':classe', $classe, $classe === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':annee', $annee, $annee === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':statut', $statut, $statut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':retard', (int) $retard, PDO::PARAM_INT);
        $statement->bindValue(':age', '-' . self::DELAI_BROUILLON_RETARD . ' days', PDO::PARAM_STR);
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compter(?int $classe = null, ?string $annee = null, ?string $statut = null, bool $retard = false): int
    {
        $statement = \db()->prepare(
            'SELECT COUNT(*)
             FROM inscription
             WHERE (:classe IS NULL OR id_classe = :classe)
               AND (:annee IS NULL OR anne_academique = :annee)
               AND (:statut IS NULL OR statut = :statut)
               AND (:retard = 0 OR (statut = \'brouillon\'
                    AND datetime(date_creation) <= datetime(\'now\', :age)))'
        );
        $statement->bindValue(':classe', $classe, $classe === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':annee', $annee, $annee === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':statut', $statut, $statut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':retard', (int) $retard, PDO::PARAM_INT);
        $statement->bindValue(':age', '-' . self::DELAI_BROUILLON_RETARD . ' days', PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public static function classes(): array
    {
        return \db()->query('SELECT id_classe, libelle FROM classe ORDER BY libelle')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function annees(): array
    {
        return \db()->query('SELECT DISTINCT anne_academique FROM inscription ORDER BY anne_academique DESC')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function etudiants(): array
    {
        return \db()->query('SELECT id_etudiant, matricule, nom, prenom FROM etudiant ORDER BY nom, prenom, matricule')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function creer(int $etudiant, int $classe, string $annee, int $idUtilisateur, bool $brouillon = false): ?int
    {
        $statut = $brouillon ? 'brouillon' : 'validee';
        $db = \db();
        $statement = $db->prepare(
            'INSERT INTO inscription (id_etudiant, id_classe, anne_academique, statut, date_creation)
             VALUES (:etudiant, :classe, :annee, :statut, CURRENT_TIMESTAMP)
             ON CONFLICT (id_etudiant, anne_academique) DO NOTHING'
        );
        $db->beginTransaction();
        try {
            $statement->execute([
                'etudiant' => $etudiant,
                'classe' => $classe,
                'annee' => $annee,
                'statut' => $statut,
            ]);
            if ($statement->rowCount() !== 1) {
                $db->rollBack();
                return null;
            }

            $idInscription = (int) $db->lastInsertId();
            self::enregistrerHistorique($idInscription, null, $statut, null, $idUtilisateur);
            $db->commit();
            return $idInscription;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public static function changerStatut(int $id, string $actuel, string $suivant, int $idUtilisateur): bool
    {
        if ($idUtilisateur < 1 || !in_array($suivant, self::TRANSITIONS[$actuel] ?? [], true)) {
            return false;
        }

        $db = \db();
        $db->beginTransaction();
        try {
            $moyenne = null;
            if (in_array($actuel, ['validee', 'cloturee'], true)) {
                $moyenne = (new MoyenneModel($db))->annuelle($id);
            }

            $requete = $db->prepare(
                "UPDATE inscription SET statut = :suivant
                 WHERE id_inscription = :id AND statut = :actuel
                   AND (:suivant <> 'annulee' OR NOT EXISTS (SELECT 1 FROM note WHERE id_inscription = :id))"
            );
            $requete->execute(['suivant' => $suivant, 'id' => $id, 'actuel' => $actuel]);
            if ($requete->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }

            if (in_array($suivant, ['validee', 'cloturee'], true)) {
                $moyenne = (new MoyenneModel($db))->annuelle($id);
            }
            self::enregistrerHistorique($id, $actuel, $suivant, $moyenne, $idUtilisateur);
            $db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $exception;
        }
    }

    public static function trouver(int $id): ?array
    {
        $statement = \db()->prepare(
            'SELECT i.id_inscription, i.id_etudiant, i.id_classe, i.anne_academique, i.statut, i.date_creation,
                    e.matricule, e.nom, e.prenom, c.libelle
             FROM inscription i
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             WHERE i.id_inscription = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function historique(int $id): array
    {
        $statement = \db()->prepare(
            'SELECT h.id_historique, h.id_utilisateur, h.ancien_statut, h.nouveau_statut, h.moyenne,
                    h.date_changement, u.nom_utilisateur AS utilisateur
             FROM historique_inscription h
             LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_utilisateur
             WHERE h.id_inscription = :id
             ORDER BY h.date_changement, h.id_historique'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function modifier(int $id, int $etudiant, int $classe, string $annee): bool
    {
        $statement = \db()->prepare(
            'UPDATE inscription
             SET id_etudiant = :etudiant, id_classe = :classe, anne_academique = :annee
             WHERE id_inscription = :id'
        );
        $statement->execute(['id' => $id, 'etudiant' => $etudiant, 'classe' => $classe, 'annee' => $annee]);

        return $statement->rowCount() === 1;
    }

    public static function supprimer(int $id): bool
    {
        $statement = \db()->prepare('DELETE FROM inscription WHERE id_inscription = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    private static function enregistrerHistorique(
        int $idInscription,
        ?string $ancienStatut,
        string $nouveauStatut,
        ?float $moyenne,
        int $idUtilisateur
    ): void {
        $statement = \db()->prepare(
            'INSERT INTO historique_inscription
                (id_inscription, ancien_statut, nouveau_statut, moyenne, id_utilisateur)
             VALUES (:inscription, :ancien, :nouveau, :moyenne, :utilisateur)'
        );
        $statement->execute([
            'inscription' => $idInscription,
            'ancien' => $ancienStatut,
            'nouveau' => $nouveauStatut,
            'moyenne' => $moyenne,
            'utilisateur' => $idUtilisateur,
        ]);
    }
}
