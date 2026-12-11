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
		$chemin = class_exists(\Flight::class, false) ? \Flight::get('scolaris.db_path') : null;
		$chemin ??= dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . ($_ENV['DB_PATH'] ?? 'data/relevenote.db');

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

function flash_input(array $input): void
{
	$ignored = ['_token', 'csrf', 'confirmation', 'fichier'];
	$values = [];

	foreach ($input as $name => $value) {
		if (!is_string($name) || in_array(strtolower($name), $ignored, true)
			|| str_contains(strtolower($name), 'password')
			|| str_contains(strtolower($name), 'mot_de_passe')
			|| !is_scalar($value)) {
			continue;
		}

		$values[$name] = (string) $value;
	}

	$_SESSION['old_input'] = $values;
}

function old_input(string $name, mixed $default = ''): mixed
{
	return $_SESSION['old_input'][$name] ?? $default;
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

function dedupliquer_soumission(): void
{
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['_request_token'])) {
		return;
	}

	$jeton = $_POST['_request_token'];
	if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{32}\z/D', $jeton)) {
		return;
	}

	$maintenant = time();
	$jetons = $_SESSION['request_tokens'] ?? [];
	$jetons = is_array($jetons)
		? array_filter($jetons, static fn ($date): bool => is_int($date) && $date >= $maintenant - 604800)
		: [];

	if (isset($jetons[$jeton])) {
		flash('info', 'Cette demande a déjà été reçue. Aucune action supplémentaire n’a été effectuée.');
		$retour = $_POST['_request_return'] ?? '/';
		$retourValide = is_string($retour) && preg_match('/[\r\n]/', $retour) !== 1;
		$parties = $retourValide ? parse_url($retour) : false;
		$chemin = is_array($parties) ? ($parties['path'] ?? '/') : '/';
		if (!$retourValide || !is_string($chemin) || !str_starts_with($chemin, '/') || str_starts_with($chemin, '//')
			|| str_contains($chemin, '\\')) {
			$chemin = '/';
			$parties = [];
		}
		$destination = $chemin . (isset($parties['query']) ? '?' . $parties['query'] : '');
		header('Location: ' . $destination, true, 303);
		exit;
	}

	$jetons[$jeton] = $maintenant;
	$_SESSION['request_tokens'] = $jetons;
}

function redirect_to(string $url): void
{
	\Flight::redirect($url);
	exit;
}
