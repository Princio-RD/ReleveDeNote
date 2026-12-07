<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Accès à la table utilisateur : uniquement du SQL via PDO.
 */
class UtilisateurModel
{
	private PDO $pdo;

	public function __construct()
	{
		$this->pdo = db();
	}

	public function tous(): array
	{
		return $this->pdo->query(
			'SELECT u.id_utilisateur, u.nom_utilisateur, u.role, u.id_etudiant, e.nom, e.prenom
			 FROM utilisateur u
			 LEFT JOIN etudiant e ON e.id_etudiant = u.id_etudiant
			 ORDER BY u.role, u.nom_utilisateur'
		)->fetchAll();
	}

	/** Étudiants qui n'ont pas encore de compte (RG20). */
	public function etudiantsSansCompte(): array
	{
		return $this->pdo->query(
			'SELECT e.id_etudiant, e.matricule, e.nom, e.prenom
			 FROM etudiant e
			 LEFT JOIN utilisateur u ON u.id_etudiant = e.id_etudiant
			 WHERE u.id_utilisateur IS NULL
			 ORDER BY e.nom, e.prenom'
		)->fetchAll();
	}

	public function parId(int $id): ?array
	{
		$requete = $this->pdo->prepare(
			'SELECT id_utilisateur, nom_utilisateur, mdp, role, id_etudiant
			 FROM utilisateur WHERE id_utilisateur = ?'
		);
		$requete->execute([$id]);

		return $requete->fetch() ?: null;
	}

	public function parLogin(string $login): ?array
	{
		$requete = $this->pdo->prepare(
			'SELECT id_utilisateur, nom_utilisateur, mdp, role, id_etudiant
			 FROM utilisateur WHERE nom_utilisateur = ?'
		);
		$requete->execute([$login]);

		return $requete->fetch() ?: null;
	}

	public function loginPris(string $login, int $sauf = 0): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT id_utilisateur FROM utilisateur
			 WHERE nom_utilisateur = ? AND id_utilisateur <> ?'
		);
		$requete->execute([$login, $sauf]);

		return $requete->fetch() !== false;
	}

	public function etudiantLie(int $idEtudiant): bool
	{
		$requete = $this->pdo->prepare('SELECT id_utilisateur FROM utilisateur WHERE id_etudiant = ?');
		$requete->execute([$idEtudiant]);

		return $requete->fetch() !== false;
	}

	public function creer(string $login, string $hache, string $role, ?int $idEtudiant): void
	{
		$this->pdo->prepare(
			'INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant) VALUES (?, ?, ?, ?)'
		)->execute([$login, $hache, $role, $idEtudiant]);
	}

	/** Met à jour l'identifiant, et le mot de passe seulement si un hachage est fourni. */
	public function modifier(int $id, string $login, ?string $hache): void
	{
		if ($hache === null) {
			$this->pdo->prepare('UPDATE utilisateur SET nom_utilisateur = ? WHERE id_utilisateur = ?')
				->execute([$login, $id]);
			return;
		}

		$this->pdo->prepare('UPDATE utilisateur SET nom_utilisateur = ?, mdp = ? WHERE id_utilisateur = ?')
			->execute([$login, $hache, $id]);
	}

	public function changerMotDePasse(int $id, string $hache): void
	{
		$this->pdo->prepare('UPDATE utilisateur SET mdp = ? WHERE id_utilisateur = ?')
			->execute([$hache, $id]);
	}

	public function supprimer(int $id): void
	{
		$this->pdo->prepare('DELETE FROM utilisateur WHERE id_utilisateur = ?')->execute([$id]);
	}

	public function nombreAdmins(): int
	{
		return (int) $this->pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'ADMIN'")->fetchColumn();
	}
}
