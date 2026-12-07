<?php

/*
 * Chargement minimal du fichier .env (sans dépendance externe).
 *
 * Les variables sont injectées dans $_ENV / $_SERVER / getenv() uniquement si
 * elles n'existent pas déjà dans l'environnement du serveur. Le fichier .env
 * reste à la racine du projet, à côté de composer.json.
 *
 * Format accepté : CLE=valeur, lignes vides et commentaires (#) ignorés,
 * espaces autour du nom et de la valeur supprimés, guillemets optionnels.
 */

$envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile) === true) {
	$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

	foreach ($lines as $line) {
		$line = trim($line);

		if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
			continue;
		}

		[$key, $value] = explode('=', $line, 2);
		$key   = trim($key);
		$value = trim($value);

		// Retire les guillemets simples ou doubles encadrant la valeur
		$length = strlen($value);
		if ($length >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$length - 1] === $value[0]) {
			$value = substr($value, 1, -1);
		}

		if ($key === '' || array_key_exists($key, $_ENV) === true) {
			continue;
		}

		$_ENV[$key]    = $value;
		$_SERVER[$key] = $value;
		putenv($key . '=' . $value);
	}
}
