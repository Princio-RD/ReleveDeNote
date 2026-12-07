<?php

/*
 * Fonctions utilitaires de l'application (hors dossier app/config).
 *
 * - db()         : connexion PDO SQLite partagée
 * - e()          : échappe une valeur pour le HTML
 * - flash()      : enregistre un message pour la page suivante
 * - flash_get()  : lit puis vide les messages en attente
 * - csrf_token() : jeton anti-CSRF de la session
 * - csrf_field() : champ caché à mettre dans chaque formulaire
 * - csrf_check() : vérifie le jeton reçu
 * - redirect_to(): redirige puis arrête la requête
 */

/**
 * Connexion SQLite en PDO simple, réutilisée pendant toute la requête.
 * Le chemin du fichier vient de DB_PATH (fichier .env, chargé par config.php).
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

function e(mixed $valeur): string
{
	return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function flash(string $type, string $message): void
{
	if (isset($_SESSION['flash']) === false) {
		$_SESSION['flash'] = [];
	}

	$_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * @return list<array{type: string, message: string}>
 */
function flash_get(): array
{
	$messages = $_SESSION['flash'] ?? [];
	unset($_SESSION['flash']);

	return is_array($messages) ? $messages : [];
}

function csrf_token(): string
{
	if (empty($_SESSION['csrf']) === true) {
		$_SESSION['csrf'] = bin2hex(random_bytes(16));
	}

	return (string) $_SESSION['csrf'];
}

function csrf_field(): string
{
	return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): bool
{
	return hash_equals(csrf_token(), (string) ($_POST['_token'] ?? ''));
}

function redirect_to(string $url): void
{
	\Flight::redirect($url);
	exit;
}
