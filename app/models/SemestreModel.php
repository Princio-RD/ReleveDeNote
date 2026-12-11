<?php

declare(strict_types=1);

namespace app\models;

/**
 * Accès à la table semestre : uniquement du SQL, avec la connexion partagée db().
 */
class SemestreModel extends Model
{

	public function tous(): array
	{
		return $this->pdo->query(
			'SELECT id_semestre, libelle, annee_academique FROM semestre
			 ORDER BY annee_academique DESC, libelle'
		)->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare(
			'SELECT id_semestre, libelle, annee_academique FROM semestre WHERE id_semestre = ?'
		);
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	public function anneePris(string $annee, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_semestre FROM semestre WHERE annee_academique = ? AND id_semestre <> ?'
		);
		$requete->execute([$annee, $sauf]);

		return $requete->fetch() !== false;
	}

	public function libelleAnneePris(string $libelle, string $annee, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_semestre FROM semestre
			 WHERE libelle = ? AND annee_academique = ? AND id_semestre <> ?'
		);
		$requete->execute([$libelle, $annee, $sauf]);
		return $requete->fetch() !== false;
	}

	public function creer(string $libelle, string $annee): void
	{
		$this->pdo->prepare('INSERT INTO semestre (libelle, annee_academique) VALUES (?, ?)')
			->execute([$libelle, $annee]);
	}

	public function modifier(int $id, string $libelle, string $annee): void
	{
		$this->pdo->prepare('UPDATE semestre SET libelle = ?, annee_academique = ? WHERE id_semestre = ?')
			->execute([$libelle, $annee, $id]);
	}

	public function supprimer(int $id): bool
	{
		$requete = $this->pdo->prepare('DELETE FROM semestre WHERE id_semestre = ?');
		$requete->execute([$id]);
		return $requete->rowCount() === 1;
	}
}
