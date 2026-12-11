<?php

declare(strict_types=1);

namespace app\models;

/**
 * Accès à la table matiere_semestre : uniquement du SQL, avec la connexion partagée db().
 */
class MatiereSemestreModel extends Model
{

	/** Maquette d'un semestre : matières et coefficients. */
	public function parSemestre(int $idSemestre): array
	{
		$requete = $this->pdo->prepare(
			'SELECT ms.id_matiere_semestre, ms.id_matiere, ms.id_semestre, ms.coefficient,
			        ms.id_enseignant, m.libelle,
			        e.nom AS enseignant_nom, e.prenom AS enseignant_prenom
			 FROM matiere_semestre ms
			 JOIN matiere m ON m.id_matiere = ms.id_matiere
			 LEFT JOIN enseignant e ON e.id_enseignant = ms.id_enseignant
			 WHERE ms.id_semestre = ?
			 ORDER BY m.libelle'
		);
		$requete->execute([$idSemestre]);

		return $requete->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare(
			'SELECT id_matiere_semestre, id_matiere, id_semestre, coefficient, id_enseignant
			 FROM matiere_semestre WHERE id_matiere_semestre = ?'
		);
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	/** RG05 : une matière n'apparaît qu'une fois dans un semestre. */
	public function existe(int $idMatiere, int $idSemestre, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_matiere_semestre FROM matiere_semestre
			 WHERE id_matiere = ? AND id_semestre = ? AND id_matiere_semestre <> ?'
		);
		$requete->execute([$idMatiere, $idSemestre, $sauf]);

		return $requete->fetch() !== false;
	}

	public function creer(int $idMatiere, int $idSemestre, float $coefficient, ?int $idEnseignant = null): void
	{
		$this->pdo->prepare(
			'INSERT INTO matiere_semestre (id_matiere, id_semestre, coefficient, id_enseignant)
			 VALUES (?, ?, ?, ?)'
		)->execute([$idMatiere, $idSemestre, $coefficient, $idEnseignant]);
	}

	public function modifier(int $id, int $idMatiere, int $idSemestre, float $coefficient, ?int $idEnseignant = null): void
	{
		$this->pdo->prepare(
			'UPDATE matiere_semestre
			 SET id_matiere = ?, id_semestre = ?, coefficient = ?, id_enseignant = ?
			 WHERE id_matiere_semestre = ?'
		)->execute([$idMatiere, $idSemestre, $coefficient, $idEnseignant, $id]);
	}

	public function supprimer(int $id): bool
	{
		$requete = $this->pdo->prepare('DELETE FROM matiere_semestre WHERE id_matiere_semestre = ?');
		$requete->execute([$id]);
		return $requete->rowCount() === 1;
	}
}
