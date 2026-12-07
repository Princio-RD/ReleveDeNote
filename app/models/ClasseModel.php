<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Accès à la table classe : uniquement du SQL via PDO.
 */
class ClasseModel
{
	private PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}

	public function toutes(): array
	{
		return $this->pdo->query('SELECT id_classe, libelle FROM classe ORDER BY libelle')->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare('SELECT id_classe, libelle FROM classe WHERE id_classe = ?');
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	public function libellePris(string $libelle, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_classe FROM classe WHERE libelle = ? AND id_classe <> ?'
		);
		$requete->execute([$libelle, $sauf]);

		return $requete->fetch() !== false;
	}

	public function creer(string $libelle): void
	{
		$this->pdo->prepare('INSERT INTO classe (libelle) VALUES (?)')->execute([$libelle]);
	}

	public function modifier(int $id, string $libelle): void
	{
		$this->pdo->prepare('UPDATE classe SET libelle = ? WHERE id_classe = ?')->execute([$libelle, $id]);
	}

	public function supprimer(int $id): void
	{
		$this->pdo->prepare('DELETE FROM classe WHERE id_classe = ?')->execute([$id]);
	}
}
