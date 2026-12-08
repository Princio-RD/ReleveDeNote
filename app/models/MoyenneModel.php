<?php

namespace app\models;

use PDO;

final class MoyenneModel
{
    private const MOYENNES_MATIERES =
            'SELECT i.id_inscription, ms.id_matiere_semestre, s.id_semestre, s.libelle AS semestre,
                    m.libelle AS matiere, COALESCE(AVG(n.coefficient_saisi), ms.coefficient) AS coefficient,
                    AVG(n.note) AS moyenne
             FROM inscriptions_selectionnees i
             JOIN semestre s ON s.annee_academique = i.anne_academique
             JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             LEFT JOIN note n ON n.id_matiere_semestre = ms.id_matiere_semestre
                             AND n.id_inscription = i.id_inscription
                             AND n.deleted_at IS NULL
             GROUP BY i.id_inscription, ms.id_matiere_semestre, s.id_semestre, s.libelle, m.libelle, ms.coefficient';

    private const INSCRIPTION_INDIVIDUELLE =
        'WITH inscriptions_selectionnees AS (
            SELECT * FROM inscription WHERE id_inscription = :inscription AND statut IN (\'validee\', \'cloturee\')
        ) ';

    public function __construct(private PDO $db)
    {
    }

    public function parMatiere(int $inscription): array
    {
        $statement = $this->db->prepare(
            self::INSCRIPTION_INDIVIDUELLE .
            'SELECT id_matiere_semestre, id_semestre, semestre, matiere, coefficient, moyenne
             FROM (' . self::MOYENNES_MATIERES . ')
             ORDER BY id_semestre, matiere, id_matiere_semestre'
        );
        $statement->execute(['inscription' => $inscription]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private const MOYENNES_SEMESTRES =
            'SELECT i.id_inscription, s.id_semestre, s.libelle AS semestre,
                    SUM(m.moyenne * m.coefficient) / NULLIF(SUM(m.coefficient), 0) AS moyenne
             FROM inscriptions_selectionnees i
             JOIN semestre s ON s.annee_academique = i.anne_academique
             LEFT JOIN matieres m ON m.id_inscription = i.id_inscription
                  AND m.id_semestre = s.id_semestre AND m.moyenne IS NOT NULL
             GROUP BY i.id_inscription, s.id_semestre, s.libelle';

    public function parSemestre(int $inscription): array
    {
        $statement = $this->db->prepare(
            self::INSCRIPTION_INDIVIDUELLE . ', matieres AS (' . self::MOYENNES_MATIERES . ')
             SELECT id_semestre, semestre, moyenne FROM (' . self::MOYENNES_SEMESTRES . ')
             ORDER BY id_semestre'
        );
        $statement->execute(['inscription' => $inscription]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function annuelle(int $inscription): ?float
    {
        $statement = $this->db->prepare(
            self::INSCRIPTION_INDIVIDUELLE . ', matieres AS (' . self::MOYENNES_MATIERES . ')
             SELECT AVG(moyenne) FROM (' . self::MOYENNES_SEMESTRES . ') AS semestres'
        );
        $statement->execute(['inscription' => $inscription]);
        $moyenne = $statement->fetchColumn();

        return $moyenne === null ? null : (float) $moyenne;
    }

    private const CLASSEMENT =
            'WITH inscriptions_selectionnees AS (
                 SELECT * FROM inscription WHERE id_classe = :classe AND anne_academique = :annee
                   AND statut IN (\'validee\', \'cloturee\')
             ), matieres AS (' . self::MOYENNES_MATIERES . '),
             semestres AS (' . self::MOYENNES_SEMESTRES . '),
             resultats AS (
                 SELECT id_inscription, AVG(moyenne) AS moyenne
                 FROM semestres
                 WHERE :semestre IS NULL OR id_semestre = :semestre
                 GROUP BY id_inscription
             ), classement AS (
             SELECT i.id_etudiant, r.moyenne, COUNT(*) OVER () AS effectif,
                    CASE WHEN r.moyenne IS NOT NULL
                         THEN RANK() OVER (ORDER BY r.moyenne DESC)
                    END AS rang
             FROM inscriptions_selectionnees i
             LEFT JOIN resultats r ON r.id_inscription = i.id_inscription
             ) ';

    public function classement(int $classe, string $annee, ?int $semestre): array
    {
        $statement = $this->db->prepare(
            self::CLASSEMENT . 'SELECT e.matricule, e.nom, e.prenom, c.moyenne, c.rang
             FROM classement c JOIN etudiant e ON e.id_etudiant = c.id_etudiant
             ORDER BY c.moyenne DESC, e.nom, e.prenom, e.matricule'
        );
        $statement->execute(['classe' => $classe, 'annee' => $annee, 'semestre' => $semestre]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function rangPersonnel(int $etudiant, int $classe, string $annee, ?int $semestre): ?array
    {
        $statement = $this->db->prepare(
            self::CLASSEMENT . 'SELECT rang, effectif FROM classement WHERE id_etudiant = :etudiant'
        );
        $statement->execute([
            'classe' => $classe, 'annee' => $annee, 'semestre' => $semestre, 'etudiant' => $etudiant,
        ]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
