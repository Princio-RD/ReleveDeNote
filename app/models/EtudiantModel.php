<?php

declare(strict_types=1);

namespace app\models;

class EtudiantModel extends Model
{

	public function tous(): array
	{
		return $this->tousPagines(20, 0);
	}

	public function tousPagines(int $limite, int $offset): array
	{
		$requete = $this->pdo->prepare(
			'SELECT * FROM etudiant ORDER BY nom, prenom, matricule LIMIT ? OFFSET ?'
		);
		$requete->execute([$limite, $offset]);
		return $requete->fetchAll();
	}

	public function compter(?string $terme = null): int
	{
		if ($terme === null || trim($terme) === '') {
			return (int) $this->pdo->query('SELECT COUNT(*) FROM etudiant')->fetchColumn();
		}

		$requete = $this->pdo->prepare(
			'SELECT COUNT(*) FROM etudiant
			 WHERE nom LIKE ? OR prenom LIKE ? OR matricule LIKE ?'
		);
		$motif = '%' . trim($terme) . '%';
		$requete->execute([$motif, $motif, $motif]);
		return (int) $requete->fetchColumn();
	}

	public function rechercherPagines(string $terme, int $limite, int $offset): array
	{
		$requete = $this->pdo->prepare(
			'SELECT * FROM etudiant
			 WHERE nom LIKE ? OR prenom LIKE ? OR matricule LIKE ?
			 ORDER BY nom, prenom, matricule LIMIT ? OFFSET ?'
		);
		$motif = '%' . trim($terme) . '%';
		$requete->execute([$motif, $motif, $motif, $limite, $offset]);
		return $requete->fetchAll();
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

	public function supprimer(int $id): bool
	{
		$requete = $this->pdo->prepare('DELETE FROM etudiant WHERE id_etudiant = ?');
		$requete->execute([$id]);
		return $requete->rowCount() === 1;
	}

	public function inscriptions(int $id, bool $actives = false): array
	{
		$requete = $this->pdo->prepare(
			'SELECT i.id_inscription, i.id_classe, i.anne_academique, c.libelle AS classe
			 FROM inscription i
			 JOIN classe c ON c.id_classe = i.id_classe
			 WHERE i.id_etudiant = ?
			   AND (? = 0 OR i.statut IN (\'validee\', \'cloturee\'))
			 ORDER BY i.anne_academique DESC, c.libelle'
		);
		$requete->bindValue(1, $id, \PDO::PARAM_INT);
		$requete->bindValue(2, (int) $actives, \PDO::PARAM_INT);
		$requete->execute();
		return $requete->fetchAll();
	}
}
