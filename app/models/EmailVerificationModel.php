<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use RuntimeException;

final class EmailVerificationModel extends Model
{
	private const TOKEN_LIFETIME = 86400;
	private const RESEND_DELAY = 60;

	public function profile(int $idUtilisateur): array
	{
		$statement = $this->pdo->prepare(
			'SELECT email, email_verified_at, pending_email,
			        email_verification_last_sent_at
			 FROM utilisateur WHERE id_utilisateur = ?'
		);
		$statement->execute([$idUtilisateur]);

		return $statement->fetch(PDO::FETCH_ASSOC) ?: [
			'email' => '',
			'email_verified_at' => null,
			'pending_email' => null,
			'email_verification_last_sent_at' => null,
		];
	}

	public function estVerifie(int $idUtilisateur): bool
	{
		$profile = $this->profile($idUtilisateur);

		return $profile['email_verified_at'] !== null && $profile['email'] !== '';
	}

	/**
	 * @return array{status: string, wait: int}
	 */
	public function demander(int $idUtilisateur, string $email): array
	{
		if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			throw new \InvalidArgumentException('Une adresse e-mail valide est requise.');
		}
		$email = strtolower($email);

		$now = time();
		$token = bin2hex(random_bytes(32));
		$this->pdo->exec('BEGIN IMMEDIATE');
		try {
			$profile = $this->profile($idUtilisateur);
			$accountExists = $this->pdo->prepare('SELECT 1 FROM utilisateur WHERE id_utilisateur = ?');
			$accountExists->execute([$idUtilisateur]);
			if ($accountExists->fetchColumn() === false) {
				throw new RuntimeException('Impossible de vérifier l’adresse : le compte utilisateur est introuvable.');
			}
			if ($this->adressePrise($email, $idUtilisateur)) {
				$this->pdo->exec('COMMIT');
				return ['status' => 'address_taken', 'wait' => 0];
			}
			$pending = $profile['pending_email'];
			if ($profile['email_verified_at'] !== null && $email === $profile['email'] && $pending === null) {
				$this->pdo->exec('COMMIT');
				return ['status' => 'already_verified', 'wait' => 0];
			}
			if ($profile['email_verified_at'] !== null && $email === $profile['email'] && $pending !== null) {
				$this->pdo->prepare(
					'UPDATE utilisateur
					 SET pending_email = NULL, email_verification_token_hash = NULL,
					     email_verification_expires_at = NULL
					 WHERE id_utilisateur = ?'
				)->execute([$idUtilisateur]);
				$this->pdo->exec('COMMIT');
				return ['status' => 'cancelled', 'wait' => 0];
			}

			$lastSentAt = $profile['email_verification_last_sent_at'];
			if ($lastSentAt !== null && $now - (int) $lastSentAt < self::RESEND_DELAY) {
				$target = $pending ?? $profile['email'];
				if ($email !== $target) {
					$this->pdo->prepare(
						'UPDATE utilisateur
						 SET pending_email = ?, email_verification_token_hash = NULL,
						     email_verification_expires_at = ?
						 WHERE id_utilisateur = ?'
					)->execute([$email, $now, $idUtilisateur]);
				}
				$this->pdo->exec('COMMIT');
				return ['status' => 'wait', 'wait' => self::RESEND_DELAY - ($now - (int) $lastSentAt)];
			}

			$newAddress = $profile['email_verified_at'] === null || $email !== $profile['email'];
			$tokenHash = hash('sha256', $token);
			$this->pdo->prepare(
				'UPDATE utilisateur
				 SET pending_email = ?, email_verification_token_hash = ?,
				     email_verification_expires_at = ?, email_verification_last_sent_at = ?
				 WHERE id_utilisateur = ?'
			)->execute([
				$newAddress ? $email : null,
				$tokenHash,
				$now + self::TOKEN_LIFETIME,
				$now,
				$idUtilisateur,
			]);
			$this->pdo->exec('COMMIT');
		} catch (\Throwable $exception) {
			$this->pdo->exec('ROLLBACK');
			throw $exception;
		}

		$this->ecrireCourrielSimule($email, '/verifier-email?token=' . $token);

		return ['status' => 'sent', 'wait' => 0];
	}

	public function utilisateurDuJeton(string $token): ?array
	{
		if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
			return null;
		}

		$statement = $this->pdo->prepare(
			'SELECT email, pending_email
			 FROM utilisateur
			 WHERE email_verification_token_hash = ? AND email_verification_expires_at > ?'
		);
		$statement->execute([hash('sha256', $token), time()]);
		$profile = $statement->fetch(PDO::FETCH_ASSOC);
		if ($profile === false) {
			return null;
		}

		return ['email' => $profile['pending_email'] ?? $profile['email']];
	}

	public function confirmer(string $token): ?array
	{
		if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
			return null;
		}

		$this->pdo->exec('BEGIN IMMEDIATE');
		try {
			$statement = $this->pdo->prepare(
				'SELECT id_utilisateur, email, pending_email
				 FROM utilisateur
				 WHERE email_verification_token_hash = ? AND email_verification_expires_at > ?'
			);
			$statement->execute([hash('sha256', $token), time()]);
			$profile = $statement->fetch(PDO::FETCH_ASSOC);
			if ($profile === false) {
				$this->pdo->exec('ROLLBACK');
				return null;
			}

			$email = $profile['pending_email'] ?? $profile['email'];
			if ($email === '') {
				$this->pdo->exec('ROLLBACK');
				return null;
			}

			$idUtilisateur = (int) $profile['id_utilisateur'];
			if ($this->adressePrise($email, $idUtilisateur)) {
				$this->pdo->exec('ROLLBACK');
				return ['status' => 'address_taken', 'id' => $idUtilisateur];
			}
			$this->pdo->prepare(
				'UPDATE utilisateur
				 SET email = ?, pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP,
				     email_verification_token_hash = NULL, email_verification_expires_at = NULL,
				     email_verification_last_sent_at = NULL
				 WHERE id_utilisateur = ?'
			)->execute([$email, $idUtilisateur]);
			$this->pdo->exec('COMMIT');

			return ['status' => 'verified', 'id' => $idUtilisateur];
		} catch (\Throwable $exception) {
			$this->pdo->exec('ROLLBACK');
			throw $exception;
		}
	}

	private function adressePrise(string $email, int $id): bool
	{
		$requete = $this->pdo->prepare(
			'SELECT 1 FROM utilisateur WHERE id_utilisateur <> :id
			 AND (lower(trim(email)) = :email OR lower(trim(nom_utilisateur)) = :email)'
		);
		$requete->execute(['id' => $id, 'email' => strtolower($email)]);
		return $requete->fetchColumn() !== false;
	}

	private function ecrireCourrielSimule(string $email, string $lien): void
	{
		$directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';
		if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
			throw new RuntimeException('Impossible de créer le répertoire du journal de courriels simulés.');
		}

		$line = json_encode([
			'date_utc' => gmdate(DATE_ATOM),
			'destinataire' => $email,
			'objet' => 'Vérification de votre adresse e-mail',
			'lien' => $lien,
		], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		$log = $directory . DIRECTORY_SEPARATOR . 'email-verification.log';
		if ($line === false || file_put_contents($log, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
			throw new RuntimeException('Impossible d’écrire le courriel simulé dans app/log/email-verification.log.');
		}
	}
}
