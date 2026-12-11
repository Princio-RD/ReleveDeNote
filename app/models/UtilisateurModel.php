<?php

declare(strict_types=1);

namespace app\models;

/**
 * Accès à la table utilisateur : uniquement du SQL, avec la connexion partagée db().
 */
class UtilisateurModel extends Model
{
	private function assurerTableProfil(): void
	{
		$this->pdo->exec(
			'CREATE TABLE IF NOT EXISTS profil_utilisateur (
				id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
				nom_affiche TEXT NOT NULL,
				email TEXT NOT NULL
			)'
		);
	}

	public function coordonnees(int $id): array
	{
		$this->assurerTableProfil();
		$requete = $this->pdo->prepare(
			'SELECT COALESCE(p.nom_affiche, \'\') AS nom_affiche,
			        u.nom_utilisateur AS email, u.email_verified_at, u.pending_email
			 FROM utilisateur u
			 LEFT JOIN profil_utilisateur p ON p.id_utilisateur = u.id_utilisateur
			 WHERE u.id_utilisateur = ?'
		);
		$requete->execute([$id]);
		return $requete->fetch() ?: [
			'nom_affiche' => '',
			'email' => '',
			'email_verified_at' => null,
			'pending_email' => null,
		];
	}

	public function compteParEmail(string $email): ?array
	{
		$this->assurerTableProfil();
		$requete = $this->pdo->prepare(
			'SELECT u.id_utilisateur, u.mdp
			 FROM utilisateur u JOIN profil_utilisateur p USING (id_utilisateur)
			 WHERE lower(trim(p.email)) = ? LIMIT 2'
		);
		$requete->execute([$email]);
		$comptes = $requete->fetchAll();
		return count($comptes) === 1 ? $comptes[0] : null;
	}

	public function enregistrerProfil(int $id, string $login, ?string $hache, string $nom, string $email): void
	{
		$this->assurerTableProfil();
		$this->pdo->beginTransaction();
		try {
			$this->modifier($id, $login, $hache);
			$this->pdo->prepare(
				'INSERT INTO profil_utilisateur (id_utilisateur, nom_affiche, email) VALUES (?, ?, ?)
				 ON CONFLICT (id_utilisateur) DO UPDATE SET nom_affiche = excluded.nom_affiche, email = excluded.email'
			)->execute([$id, $nom, $email]);
			$this->pdo->commit();
		} catch (\Throwable $exception) {
			$this->pdo->rollBack();
			throw $exception;
		}
	}


	public function tous(): array
	{
		return $this->pdo->query(
			'SELECT u.id_utilisateur, u.nom_utilisateur, u.role, u.id_etudiant,
			        e.nom AS etudiant_nom, e.prenom AS etudiant_prenom,
			        u.id_enseignant, ens.nom AS enseignant_nom, ens.prenom AS enseignant_prenom,
			        u.email_verified_at, u.pending_email
			 FROM utilisateur u
			 LEFT JOIN etudiant e ON e.id_etudiant = u.id_etudiant
			 LEFT JOIN enseignant ens ON ens.id_enseignant = u.id_enseignant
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

	public function enseignants(): array
	{
		return $this->pdo->query(
			'SELECT id_enseignant, nom, prenom, description
			 FROM enseignant ORDER BY nom, prenom'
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
			'SELECT id_utilisateur, nom_utilisateur, mdp, role, id_etudiant, id_enseignant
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

	public function etudiantExiste(int $idEtudiant): bool
	{
		$requete = $this->pdo->prepare('SELECT id_etudiant FROM etudiant WHERE id_etudiant = ?');
		$requete->execute([$idEtudiant]);

		return $requete->fetch() !== false;
	}

	public function enseignantLie(int $idEnseignant): bool
	{
		$requete = $this->pdo->prepare('SELECT id_utilisateur FROM utilisateur WHERE id_enseignant = ?');
		$requete->execute([$idEnseignant]);
		return $requete->fetch() !== false;
	}

	public function enseignantExiste(int $idEnseignant): bool
	{
		$requete = $this->pdo->prepare('SELECT id_enseignant FROM enseignant WHERE id_enseignant = ?');
		$requete->execute([$idEnseignant]);

		return $requete->fetch() !== false;
	}

	public function creer(
		string $login,
		string $hache,
		string $role,
		?int $idEtudiant,
		?int $idEnseignant = null
	): int
	{
		$this->pdo->prepare(
			'INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant, id_enseignant)
			 VALUES (?, ?, ?, ?, ?)'
		)->execute([$login, $hache, $role, $idEtudiant, $idEnseignant]);

		return (int) $this->pdo->lastInsertId();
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
