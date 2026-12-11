<?php

declare(strict_types=1);

namespace app\models;

final class ReinitialisationModel extends Model
{
	private const FENETRE = 900;
	private const VALIDITE = 1800;

	public function __construct()
	{
		parent::__construct();
		$this->pdo->exec(
			'CREATE TABLE IF NOT EXISTS reinitialisation_mdp (
				id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
				empreinte TEXT NOT NULL UNIQUE, email TEXT NOT NULL,
				version_mdp TEXT NOT NULL, expire_a INTEGER NOT NULL
			);
			CREATE TABLE IF NOT EXISTS demande_reinitialisation (
				adresse TEXT NOT NULL, ip TEXT NOT NULL, demandee_a INTEGER NOT NULL
			)'
		);
	}

	public function demander(string $email, string $ip): ?string
	{
		$depuis = time() - self::FENETRE;
		$adresse = hash('sha256', $email);
		$ip = hash('sha256', $ip);
		$this->pdo->beginTransaction();
		try {
			$this->pdo->prepare('DELETE FROM demande_reinitialisation WHERE demandee_a <= ?')->execute([$depuis]);
			$this->pdo->prepare('DELETE FROM reinitialisation_mdp WHERE expire_a <= ?')->execute([time()]);
			$limite = $this->pdo->prepare(
				'SELECT COUNT(CASE WHEN adresse = :adresse THEN 1 END) AS par_adresse,
				        COUNT(CASE WHEN ip = :ip THEN 1 END) AS par_ip
				 FROM demande_reinitialisation WHERE adresse = :adresse OR ip = :ip'
			);
			$limite->execute(['adresse' => $adresse, 'ip' => $ip]);
			$compteurs = $limite->fetch();
			$limite->closeCursor();
			if ($compteurs['par_adresse'] >= 3 || $compteurs['par_ip'] >= 10) {
				$this->pdo->commit();
				return null;
			}
			$this->pdo->prepare('INSERT INTO demande_reinitialisation VALUES (?, ?, ?)')->execute([$adresse, $ip, time()]);

			$compte = (new UtilisateurModel())->compteParEmail($email);
			$jeton = null;
			if ($compte !== null && $compte['email_verified_at'] !== null) {
				$jeton = bin2hex(random_bytes(32));
				$this->pdo->prepare(
					'INSERT INTO reinitialisation_mdp (id_utilisateur, empreinte, email, version_mdp, expire_a)
					 VALUES (?, ?, ?, ?, ?)
					 ON CONFLICT (id_utilisateur) DO UPDATE SET empreinte = excluded.empreinte,
					   email = excluded.email, version_mdp = excluded.version_mdp, expire_a = excluded.expire_a'
				)->execute([$compte['id_utilisateur'], hash('sha256', $jeton), $email, hash('sha256', $compte['mdp']), time() + self::VALIDITE]);
			}
			$this->pdo->commit();
			return $jeton;
		} catch (\Throwable $exception) {
			$this->pdo->rollBack();
			throw $exception;
		}
	}

	public function utiliser(string $jeton, string $hache): bool
	{
		$this->pdo->beginTransaction();
		try {
			$requete = $this->pdo->prepare(
				'DELETE FROM reinitialisation_mdp WHERE empreinte = ? AND expire_a > ?
				 RETURNING id_utilisateur, email, version_mdp'
			);
			$requete->execute([hash('sha256', $jeton), time()]);
			$preuve = $requete->fetch();
			$requete->closeCursor();
			$modifie = false;
			if ($preuve !== false) {
				$model = new UtilisateurModel();
				$compte = $model->compteParEmail($preuve['email']);
				if ($compte !== null && $compte['email_verified_at'] !== null
					&& (int) $compte['id_utilisateur'] === (int) $preuve['id_utilisateur']
					&& hash_equals($preuve['version_mdp'], hash('sha256', $compte['mdp']))) {
					$model->changerMotDePasse((int) $compte['id_utilisateur'], $hache);
					$modifie = true;
				}
			}
			$this->pdo->commit();
			return $modifie;
		} catch (\Throwable $exception) {
			$this->pdo->rollBack();
			throw $exception;
		}
	}

	public function estValide(string $jeton): bool
	{
		$requete = $this->pdo->prepare('SELECT 1 FROM reinitialisation_mdp WHERE empreinte = ? AND expire_a > ?');
		$requete->execute([hash('sha256', $jeton), time()]);
		return $requete->fetchColumn() !== false;
	}
}
