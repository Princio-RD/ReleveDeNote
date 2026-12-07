<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Accès à la table etudiant : uniquement du SQL via PDO.
 */
class EtudiantModel
{
	private PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}

	public function tous(): array
	{
		return $this->pdo->query('SELECT * FROM etudiant ORDER BY nom, prenom')->fetchAll();
	}

	/** Recherche par nom, prénom ou matricule. */
	public function rechercher(string $terme): array
	{
		$requete = $this->pdo->prepare(
			'SELECT * FROM etudiant
			 WHERE nom LIKE ? OR prenom LIKE ? OR matricule LIKE ?
			 ORDER BY nom, prenom'
		);
		$motif = '%' . $terme . '%';
		$requete->execute([$motif, $motif, $motif]);

		return $requete->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare('SELECT * FROM etudiant WHERE id_etudiant = ?');
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	public function matriculePris(string $matricule, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_etudiant FROM etudiant WHERE matricule = ? AND id_etudiant <> ?'
		);
		$requete->execute([$matricule, $sauf]);

		return $requete->fetch() !== false;
	}

	public function creer(string $matricule, string $nom, string $prenom, string $naissance): void
	{
		$this->pdo->prepare(
			'INSERT INTO etudiant (matricule, nom, prenom, date_naissance) VALUES (?, ?, ?, ?)'
		)->execute([$matricule, $nom, $prenom, $naissance]);
	}

	public function modifier(int $id, string $matricule, string $nom, string $prenom, string $naissance): void
	{
		$this->pdo->prepare(
			'UPDATE etudiant SET matricule = ?, nom = ?, prenom = ?, date_naissance = ? WHERE id_etudiant = ?'
		)->execute([$matricule, $nom, $prenom, $naissance, $id]);
	}

	public function supprimer(int $id): void
	{
		$this->pdo->prepare('DELETE FROM etudiant WHERE id_etudiant = ?')->execute([$id]);
	}
}
