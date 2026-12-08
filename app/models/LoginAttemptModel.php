<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class LoginAttemptModel extends Model
{
	private const WINDOW_SECONDS = 900;
	private const MAX_PAIR_FAILURES = 5;
	private const MAX_IP_FAILURES = 20;

	public function __construct(?PDO $pdo = null)
	{
		if ($pdo === null) {
			parent::__construct();
			return;
		}

		$this->pdo = $pdo;
	}

	public function blockedFor(string $ipAddress, string $login): int
	{
		$this->ensureTable();
		$now = time();
		$this->pdo->exec('DELETE FROM login_attempt WHERE updated_at < ' . ($now - 86400));

		$wait = 0;
		foreach ($this->keys($ipAddress, $login) as $key) {
			$statement = $this->pdo->prepare(
				'SELECT blocked_until FROM login_attempt WHERE bucket_hash = ?'
			);
			$statement->execute([$key]);
			$blockedUntil = (int) $statement->fetchColumn();
			$wait = max($wait, $blockedUntil - $now);
		}

		return max(0, $wait);
	}

	public function recordFailure(string $ipAddress, string $login): int
	{
		$this->ensureTable();
		$now = time();
		$wait = 0;
		$keys = $this->keys($ipAddress, $login);
		$limits = [self::MAX_IP_FAILURES, self::MAX_PAIR_FAILURES];

		foreach ($keys as $index => $key) {
			$save = $this->pdo->prepare(
				'INSERT INTO login_attempt (bucket_hash, attempts, window_started_at, blocked_until, updated_at)
				 VALUES (:key, 1, :now, 0, :updated)
				 ON CONFLICT(bucket_hash) DO UPDATE SET
				 attempts = CASE
				 	WHEN login_attempt.window_started_at <= :reset_window THEN 1
				 	ELSE login_attempt.attempts + 1
				 END,
				 window_started_at = CASE
				 	WHEN login_attempt.window_started_at <= :reset_window_start THEN :start
				 	ELSE login_attempt.window_started_at
				 END,
				 updated_at = :updated_at'
			);
			$save->execute([
				'key' => $key,
				'now' => $now,
				'updated' => $now,
				'reset_window' => $now - self::WINDOW_SECONDS,
				'reset_window_start' => $now - self::WINDOW_SECONDS,
				'start' => $now,
				'updated_at' => $now,
			]);

			$attempts = $this->pdo->prepare('SELECT attempts FROM login_attempt WHERE bucket_hash = ?');
			$attempts->execute([$key]);
			$attemptCount = (int) $attempts->fetchColumn();
			$blockedUntil = $attemptCount >= $limits[$index] ? $now + self::WINDOW_SECONDS : 0;
			$update = $this->pdo->prepare(
				'UPDATE login_attempt SET blocked_until = ?, updated_at = ? WHERE bucket_hash = ?'
			);
			$update->execute([$blockedUntil, $now, $key]);
			$wait = max($wait, $blockedUntil - $now);
		}

		return max(0, $wait);
	}

	public function clearPair(string $ipAddress, string $login): void
	{
		$this->ensureTable();
		$statement = $this->pdo->prepare('DELETE FROM login_attempt WHERE bucket_hash = ?');
		$statement->execute([$this->keys($ipAddress, $login)[1]]);
	}

	/** @return array{string, string} */
	private function keys(string $ipAddress, string $login): array
	{
		$normalizedLogin = function_exists('mb_strtolower')
			? mb_strtolower(trim($login), 'UTF-8')
			: strtolower(trim($login));
		$ipKey = hash('sha256', "ip\0" . $ipAddress);
		$pairKey = hash('sha256', "pair\0" . $ipAddress . "\0" . $normalizedLogin);

		return [$ipKey, $pairKey];
	}

	private function ensureTable(): void
	{
		$this->pdo->exec(
			'CREATE TABLE IF NOT EXISTS login_attempt (
				bucket_hash TEXT PRIMARY KEY,
				attempts INTEGER NOT NULL,
				window_started_at INTEGER NOT NULL,
				blocked_until INTEGER NOT NULL DEFAULT 0,
				updated_at INTEGER NOT NULL
			)'
		);
	}
}
