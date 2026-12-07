<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Accès à la table matiere : uniquement du SQL via PDO.
 */
class MatiereModel
{
	private PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}

	public function toutes(): array
	{
		return $this->pdo->query('SELECT id_matiere, libelle FROM matiere ORDER BY libelle')->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare('SELECT id_matiere, libelle FROM matiere WHERE id_matiere = ?');
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	public function libellePris(string $libelle, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_matiere FROM matiere WHERE libelle = ? AND id_matiere <> ?'
		);
		$requete->execute([$libelle, $sauf]);

		return $requete->fetch() !== false;
	}

	public function creer(string $libelle): void
	{
		$this->pdo->prepare('INSERT INTO matiere (libelle) VALUES (?)')->execute([$libelle]);
	}

	public function modifier(int $id, string $libelle): void
	{
		$this->pdo->prepare('UPDATE matiere SET libelle = ? WHERE id_matiere = ?')->execute([$libelle, $id]);
	}

	public function supprimer(int $id): void
	{
		$this->pdo->prepare('DELETE FROM matiere WHERE id_matiere = ?')->execute([$id]);
	}
}
