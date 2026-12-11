<?php

namespace app\models;

use PDO;

final class NoteModel
{
    public function __construct(private PDO $db)
    {
    }

    public function parInscriptionEtSemestre(int $inscription, int $semestre): array
    {
        $statement = $this->db->prepare(
            'SELECT n.id_matiere_semestre, n.note, n.date_evaluation, n.type_evaluation
             FROM note n
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             WHERE n.deleted_at IS NULL AND n.id_inscription = :inscription AND ms.id_semestre = :semestre
             ORDER BY n.date_evaluation, n.id_note'
        );
        $statement->execute(['inscription' => $inscription, 'semestre' => $semestre]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lister(
        ?int $classe = null,
        ?int $semestre = null,
        ?int $matiere = null,
        int $limite = 25,
        int $offset = 0,
        bool $archives = false,
        ?string $date = null
    ): array
    {
        $statement = $this->db->prepare(
            'SELECT n.id_note, e.matricule, e.nom, e.prenom, c.libelle AS classe,
                    i.anne_academique AS annee, m.libelle AS matiere, s.libelle AS semestre,
                    n.note, n.date_evaluation, n.type_evaluation
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE (n.deleted_at IS NOT NULL) = :archives
               AND (:classe IS NULL OR i.id_classe = :classe)
               AND (:semestre IS NULL OR s.id_semestre = :semestre)
               AND (:matiere IS NULL OR m.id_matiere = :matiere)
               AND (:date IS NULL OR n.date_evaluation = :date)
             ORDER BY n.date_evaluation DESC, n.id_note DESC'
             . ' LIMIT :limite OFFSET :offset'
        );
        $this->lierFiltres($statement, $classe, $semestre, $matiere);
        $statement->bindValue(':archives', (int) $archives, PDO::PARAM_INT);
        $statement->bindValue(':date', $date, $date === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(?int $classe, ?int $semestre, ?int $matiere, bool $archives = false, ?string $date = null): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE (n.deleted_at IS NOT NULL) = :archives
               AND (:classe IS NULL OR i.id_classe = :classe)
               AND (:semestre IS NULL OR s.id_semestre = :semestre)
               AND (:matiere IS NULL OR m.id_matiere = :matiere)
               AND (:date IS NULL OR n.date_evaluation = :date)'
        );
        $this->lierFiltres($statement, $classe, $semestre, $matiere);
        $statement->bindValue(':archives', (int) $archives, PDO::PARAM_INT);
        $statement->bindValue(':date', $date, $date === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function classes(): array
    {
        return $this->db->query('SELECT id_classe, libelle FROM classe ORDER BY libelle')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function semestres(): array
    {
        return $this->db->query(
            'SELECT id_semestre, libelle, annee_academique
             FROM semestre ORDER BY annee_academique DESC, libelle'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function matieres(): array
    {
        return $this->db->query(
            'SELECT DISTINCT m.id_matiere, m.libelle
             FROM matiere m
             JOIN matiere_semestre ms ON ms.id_matiere = m.id_matiere
             ORDER BY m.libelle'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private function lierFiltres(\PDOStatement $statement, ?int $classe, ?int $semestre, ?int $matiere): void
    {
        foreach ([
            ':classe' => $classe,
            ':semestre' => $semestre,
            ':matiere' => $matiere,
        ] as $nom => $valeur) {
            $statement->bindValue($nom, $valeur, $valeur === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        }
    }

    public function inscriptions(?int $classe = null, ?string $annee = null, bool $pourSaisie = true): array
    {
        $statement = $this->db->prepare(
            'SELECT i.id_inscription, i.anne_academique AS annee, e.matricule, e.nom, e.prenom, c.libelle AS classe
             FROM inscription i
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             WHERE (:classe IS NULL OR i.id_classe = :classe)
               AND (:annee IS NULL OR i.anne_academique = :annee)
               AND (i.statut = \'validee\' OR (:pour_saisie = 0 AND i.statut = \'cloturee\'))
             ORDER BY i.anne_academique DESC, e.nom, e.prenom, e.matricule'
        );
        $statement->bindValue(':classe', $classe, $classe === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':annee', $annee, $annee === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':pour_saisie', (int) $pourSaisie, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function matieresSemestres(?int $idEnseignant = null): array
    {
        $sql =
            'SELECT ms.id_matiere_semestre, m.libelle AS matiere, s.libelle AS semestre, s.annee_academique AS annee
             FROM matiere_semestre ms
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             ' . ($idEnseignant === null ? '' : 'WHERE ms.id_enseignant = :enseignant ')
            . 'ORDER BY s.annee_academique DESC, s.libelle, m.libelle';
        $statement = $this->db->prepare($sql);
        if ($idEnseignant !== null) {
            $statement->bindValue(':enseignant', $idEnseignant, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function notesEtudiant(
        int $idEtudiant,
        ?int $semestre = null,
        ?int $matiere = null,
        int $limite = 25,
        int $offset = 0
    ): array {
        $statement = $this->db->prepare(
            'SELECT n.id_note, n.note, n.date_evaluation, n.type_evaluation,
                    m.libelle AS matiere, s.id_semestre, s.libelle AS semestre,
                    s.annee_academique AS annee, c.libelle AS classe
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN classe c ON c.id_classe = i.id_classe
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE n.deleted_at IS NULL AND i.id_etudiant = :etudiant
               AND (:semestre IS NULL OR s.id_semestre = :semestre)
               AND (:matiere IS NULL OR m.id_matiere = :matiere)
             ORDER BY s.annee_academique DESC, s.libelle, m.libelle, n.date_evaluation DESC, n.id_note DESC
             LIMIT :limite OFFSET :offset'
        );
        $statement->bindValue(':etudiant', $idEtudiant, PDO::PARAM_INT);
        $statement->bindValue(':semestre', $semestre, $semestre === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':matiere', $matiere, $matiere === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compterNotesEtudiant(int $idEtudiant, ?int $semestre = null, ?int $matiere = null): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE n.deleted_at IS NULL AND i.id_etudiant = :etudiant
               AND (:semestre IS NULL OR s.id_semestre = :semestre)
               AND (:matiere IS NULL OR m.id_matiere = :matiere)'
        );
        $statement->bindValue(':etudiant', $idEtudiant, PDO::PARAM_INT);
        $statement->bindValue(':semestre', $semestre, $semestre === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':matiere', $matiere, $matiere === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function semestresEtudiant(int $idEtudiant): array
    {
        $statement = $this->db->prepare(
            'SELECT DISTINCT s.id_semestre, s.libelle, s.annee_academique
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE n.deleted_at IS NULL AND i.id_etudiant = :etudiant
             ORDER BY s.annee_academique DESC, s.libelle'
        );
        $statement->execute(['etudiant' => $idEtudiant]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function matieresEtudiant(int $idEtudiant, ?int $semestre = null): array
    {
        $statement = $this->db->prepare(
            'SELECT DISTINCT m.id_matiere, m.libelle
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             WHERE n.deleted_at IS NULL AND i.id_etudiant = :etudiant
               AND (:semestre IS NULL OR ms.id_semestre = :semestre)
             ORDER BY m.libelle'
        );
        $statement->bindValue(':etudiant', $idEtudiant, PDO::PARAM_INT);
        $statement->bindValue(':semestre', $semestre, $semestre === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function creer(int $inscription, int $matiereSemestre, float $note, string $date, string $type, ?int $enseignant = null): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO note (id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation, coefficient_saisi)
             SELECT i.id_inscription, ms.id_matiere_semestre, :note, :date, :type, ms.coefficient
             FROM inscription i
             JOIN semestre s ON s.annee_academique = i.anne_academique
             JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
             WHERE i.id_inscription = :inscription AND ms.id_matiere_semestre = :matiere_semestre
               AND i.statut = \'validee\'
               AND (:enseignant IS NULL OR ms.id_enseignant = :enseignant)'
        );
        $statement->execute([
            'inscription' => $inscription,
            'matiere_semestre' => $matiereSemestre,
            'note' => $note,
            'date' => $date,
            'type' => $type,
            'enseignant' => $enseignant,
        ]);

        return $statement->rowCount() === 1;
    }

    public function trouver(int $id, bool $archives = false): ?array
    {
        $statement = $this->db->prepare(
            'SELECT n.id_inscription AS inscription, n.id_matiere_semestre AS matiere_semestre,
                    n.note, n.date_evaluation, n.type_evaluation,
                    e.nom, e.prenom, e.matricule, m.libelle AS matiere, s.libelle AS semestre,
                    s.annee_academique AS annee
             FROM note n
             JOIN inscription i ON i.id_inscription = n.id_inscription
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN matiere_semestre ms ON ms.id_matiere_semestre = n.id_matiere_semestre
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE n.id_note = :id AND (n.deleted_at IS NOT NULL) = :archives'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':archives', (int) $archives, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function restaurer(int $id): bool
    {
        $requete = $this->db->prepare(
            "UPDATE note SET deleted_at = NULL
             WHERE id_note = :id AND deleted_at IS NOT NULL
               AND EXISTS (
                   SELECT 1 FROM inscription i
                   JOIN matiere_semestre ms ON ms.id_matiere_semestre = note.id_matiere_semestre
                   JOIN semestre s ON s.id_semestre = ms.id_semestre
                   WHERE i.id_inscription = note.id_inscription
                     AND i.statut IN ('validee', 'cloturee')
                     AND i.anne_academique = s.annee_academique
               )"
        );
        $requete->execute(['id' => $id]);
        return $requete->rowCount() === 1;
    }

    public function supprimer(int $id, bool $definitif = false): bool
    {
        $statement = $this->db->prepare($definitif
            ? 'DELETE FROM note WHERE id_note = :id AND deleted_at IS NOT NULL'
            : 'UPDATE note SET deleted_at = CURRENT_TIMESTAMP WHERE id_note = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function modifier(int $id, int $inscription, int $matiereSemestre, float $note, string $date, string $type): bool
    {
        $statement = $this->db->prepare(
            'UPDATE note
             SET id_inscription = :inscription, id_matiere_semestre = :matiere_semestre,
                 note = :note, date_evaluation = :date, type_evaluation = :type,
                 coefficient_saisi = CASE WHEN id_matiere_semestre = :matiere_semestre THEN coefficient_saisi
                     ELSE (SELECT coefficient FROM matiere_semestre WHERE id_matiere_semestre = :matiere_semestre) END
             WHERE id_note = :id AND deleted_at IS NULL
               AND EXISTS (
                   SELECT 1 FROM inscription i
                   JOIN semestre s ON s.annee_academique = i.anne_academique
                   JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
                   WHERE i.id_inscription = :inscription AND ms.id_matiere_semestre = :matiere_semestre
                     AND i.statut IN (\'validee\', \'cloturee\')
               )'
        );
        $statement->execute([
            'id' => $id,
            'inscription' => $inscription,
            'matiere_semestre' => $matiereSemestre,
            'note' => $note,
            'date' => $date,
            'type' => $type,
        ]);

        return $statement->rowCount() === 1;
    }
}
