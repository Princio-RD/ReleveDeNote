<?php

declare(strict_types=1);

namespace app\models;

final class InvitationModel extends Model
{
	public function __construct()
	{
		parent::__construct();
		$this->pdo->exec(
			'CREATE TABLE IF NOT EXISTS invitation_compte (
				id_etudiant INTEGER PRIMARY KEY REFERENCES etudiant(id_etudiant) ON DELETE CASCADE,
				empreinte TEXT UNIQUE NOT NULL,
				expire_a INTEGER NOT NULL
			)'
		);
	}

	public function creer(int $etudiant): ?string
	{
		$code = bin2hex(random_bytes(24));
		$requete = $this->pdo->prepare(
			'INSERT INTO invitation_compte (id_etudiant, empreinte, expire_a)
			 SELECT id_etudiant, ?, ? FROM etudiant
			 WHERE id_etudiant = ? AND NOT EXISTS (SELECT 1 FROM utilisateur WHERE id_etudiant = etudiant.id_etudiant)
			 ON CONFLICT (id_etudiant) DO UPDATE SET empreinte = excluded.empreinte, expire_a = excluded.expire_a'
		);
		$requete->execute([hash('sha256', $code), time() + 86400, $etudiant]);
		return $requete->rowCount() === 1 ? $code : null;
	}

	public function activer(string $code, string $login, string $hache): bool
	{
		$empreinte = hash('sha256', $code);
		$this->pdo->beginTransaction();
		try {
			$requete = $this->pdo->prepare(
				"INSERT INTO utilisateur (nom_utilisateur, mdp, role, id_etudiant)
				 SELECT ?, ?, 'ETUDIANT', i.id_etudiant FROM invitation_compte i
				 WHERE i.empreinte = ? AND i.expire_a > ?
				   AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE u.id_etudiant = i.id_etudiant)
				   AND NOT EXISTS (SELECT 1 FROM utilisateur u WHERE lower(trim(u.email)) = ?)
				 ON CONFLICT (nom_utilisateur) DO NOTHING"
			);
			$requete->execute([$login, $hache, $empreinte, time(), strtolower($login)]);
			$active = $requete->rowCount() === 1;
			if ($active) {
				$this->pdo->prepare('DELETE FROM invitation_compte WHERE empreinte = ?')->execute([$empreinte]);
			}
			$this->pdo->commit();
			return $active;
		} catch (\Throwable $exception) {
			$this->pdo->rollBack();
			throw $exception;
		}
	}
}
