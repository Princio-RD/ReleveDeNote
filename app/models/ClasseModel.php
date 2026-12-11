<?php

declare(strict_types=1);

namespace app\models;

class ClasseModel extends Model
{
	public const SEUIL_PLACES_FAIBLES = 5;

	public function toutes(): array
	{
		return $this->pdo->query('SELECT id_classe, libelle, nbr_etudiant AS capacite FROM classe ORDER BY libelle')->fetchAll();
	}

	public function avecPlacesFaibles(string $annee, int $seuil, ?int $idClasse = null): array
	{
		$requete = $this->pdo->prepare(
			'SELECT c.id_classe, c.libelle, c.nbr_etudiant AS capacite, COUNT(i.id_inscription) AS effectif,
			        c.nbr_etudiant - COUNT(i.id_inscription) AS places_restantes
			 FROM classe c
			 LEFT JOIN inscription i ON i.id_classe = c.id_classe
			   AND i.anne_academique = :annee
			   AND i.statut IN (\'validee\', \'cloturee\')
			 WHERE c.nbr_etudiant IS NOT NULL
			   AND (:classe IS NULL OR c.id_classe = :classe)
			 GROUP BY c.id_classe, c.libelle, c.nbr_etudiant
			 HAVING c.nbr_etudiant - COUNT(i.id_inscription) <= :seuil
			 ORDER BY places_restantes, c.libelle'
		);
		$requete->bindValue(':annee', $annee, \PDO::PARAM_STR);
		$requete->bindValue(':classe', $idClasse, $idClasse === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
		$requete->bindValue(':seuil', $seuil, \PDO::PARAM_INT);
		$requete->execute();

		return $requete->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare('SELECT id_classe, libelle, nbr_etudiant AS capacite FROM classe WHERE id_classe = ?');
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

	public function creer(string $libelle, ?int $capacite): void
	{
		$this->pdo->prepare('INSERT INTO classe (libelle, nbr_etudiant) VALUES (?, ?)')->execute([$libelle, $capacite]);
	}

	public function modifier(int $id, string $libelle, ?int $capacite): void
	{
		$this->pdo->prepare('UPDATE classe SET libelle = ?, nbr_etudiant = ? WHERE id_classe = ?')
			->execute([$libelle, $capacite, $id]);
	}

	public function supprimer(int $id): bool
	{
		$requete = $this->pdo->prepare('DELETE FROM classe WHERE id_classe = ?');
		$requete->execute([$id]);
		return $requete->rowCount() === 1;
	}
}
