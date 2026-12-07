<?php

/*
 * Connexion SQLite en PDO simple.
 *
 * La même connexion est réutilisée pendant toute la requête.
 * Le chemin du fichier vient de DB_PATH (fichier .env).
 *
 * Usage : db()->prepare('SELECT ...')->execute([...]);
 */

function db(): PDO
{
	static $pdo = null;

	if ($pdo === null) {
		$chemin = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . ($_ENV['DB_PATH'] ?? 'data/relevenote.db');

		$pdo = new PDO('sqlite:' . $chemin, null, null, [
			PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES   => false,
		]);

		// SQLite n'applique pas les clés étrangères sans ce pragma (RG07)
		$pdo->exec('PRAGMA foreign_keys = ON');
	}

	return $pdo;
}
