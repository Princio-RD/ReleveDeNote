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
             ORDER BY n.date_evaluation DESC, n.id_note DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function inscriptions(?int $classe = null, ?string $annee = null): array
    {
        $statement = $this->db->prepare(
            'SELECT i.id_inscription, i.anne_academique AS annee, e.matricule, e.nom, e.prenom, c.libelle AS classe
             FROM inscription i
             JOIN etudiant e ON e.id_etudiant = i.id_etudiant
             JOIN classe c ON c.id_classe = i.id_classe
             WHERE (:classe IS NULL OR i.id_classe = :classe)
               AND (:annee IS NULL OR i.anne_academique = :annee)
             ORDER BY i.anne_academique DESC, e.nom, e.prenom, e.matricule'
        );
        $statement->execute(['classe' => $classe, 'annee' => $annee]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function matieresSemestres(?int $compte = null): array
    {
        $statement = $this->db->prepare(
            'SELECT ms.id_matiere_semestre, m.libelle AS matiere, s.libelle AS semestre, s.annee_academique AS annee
             FROM matiere_semestre ms
             JOIN matiere m ON m.id_matiere = ms.id_matiere
             JOIN semestre s ON s.id_semestre = ms.id_semestre
             WHERE (:compte IS NULL OR EXISTS (
                 SELECT 1 FROM utilisateur u
                 WHERE u.id_utilisateur = :compte AND u.role = \'ENSEIGNANT\'
                   AND u.id_enseignant = ms.id_enseignant
             ))
             ORDER BY s.annee_academique DESC, s.libelle, m.libelle'
        );
        $statement->execute(['compte' => $compte]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function creer(
        int $inscription, int $matiereSemestre, float $note, string $date, string $type, ?int $compte = null
    ): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO note (id_inscription, id_matiere_semestre, note, date_evaluation, type_evaluation)
             SELECT i.id_inscription, ms.id_matiere_semestre, :note, :date, :type
             FROM inscription i
             JOIN semestre s ON s.annee_academique = i.anne_academique
             JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
             WHERE i.id_inscription = :inscription AND ms.id_matiere_semestre = :matiere_semestre
               AND (:compte IS NULL OR EXISTS (
                   SELECT 1 FROM utilisateur u
                   WHERE u.id_utilisateur = :compte AND u.role = \'ENSEIGNANT\'
                     AND u.id_enseignant = ms.id_enseignant
               ))'
        );
        $statement->execute([
            'inscription' => $inscription,
            'matiere_semestre' => $matiereSemestre,
            'note' => $note,
            'date' => $date,
            'type' => $type,
            'compte' => $compte,
        ]);

        return $statement->rowCount() === 1;
    }

    public function trouver(int $id): ?array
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
             WHERE n.id_note = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function supprimer(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM note WHERE id_note = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function modifier(int $id, int $inscription, int $matiereSemestre, float $note, string $date, string $type): bool
    {
        $statement = $this->db->prepare(
            'UPDATE note
             SET id_inscription = :inscription, id_matiere_semestre = :matiere_semestre,
                 note = :note, date_evaluation = :date, type_evaluation = :type
             WHERE id_note = :id
               AND EXISTS (
                   SELECT 1 FROM inscription i
                   JOIN semestre s ON s.annee_academique = i.anne_academique
                   JOIN matiere_semestre ms ON ms.id_semestre = s.id_semestre
                   WHERE i.id_inscription = :inscription AND ms.id_matiere_semestre = :matiere_semestre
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
