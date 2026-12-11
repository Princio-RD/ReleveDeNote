<?php

declare(strict_types=1);

namespace app\config;

use app\models\UtilisateurModel;
use app\utils\View;
use Flight;

/**
 * Authentification et autorisation (contrat de TODO.md §1).
 *
 * Après connexion, la session contient :
 *   $_SESSION['user'] = [
 *       'id'          => int,
 *       'role'        => 'ADMIN' | 'ENSEIGNANT' | 'ETUDIANT',
 *       'login'       => string,
 *       'id_etudiant' => int | null,
 *   ]
 *
 * Les routes protégées appellent Auth::requireLogin() ou Auth::requireRole().
 * Le rôle est toujours vérifié côté serveur (RG21, RG25).
 */
class Auth
{
	/** Rôles autorisés par le schéma (RG18). */
	public const ROLES = ['ADMIN', 'ENSEIGNANT', 'ETUDIANT'];

	/**
	 * Utilisateur connecté, ou null pour un visiteur.
	 *
	 * @return array{id: int, role: string, login: string, id_etudiant: int|null, id_enseignant?: int|null}|null
	 */
	public static function user(): ?array
	{
		$user = $_SESSION['user'] ?? null;

		if (is_array($user) === false || isset($user['id'], $user['role']) === false) {
			return null;
		}

		return $user;
	}

	public static function check(): bool
	{
		return self::user() !== null;
	}

	public static function id(): ?int
	{
		$user = self::user();

		return $user === null ? null : (int) $user['id'];
	}

	public static function role(): ?string
	{
		$user = self::user();

		return $user === null ? null : (string) $user['role'];
	}

	public static function idEtudiant(): ?int
	{
		$user = self::user();

		return ($user === null || ($user['id_etudiant'] ?? null) === null) ? null : (int) $user['id_etudiant'];
	}

	public static function actualiserSession(): void
	{
		$session = self::user();
		if ($session === null) {
			return;
		}

		$compte = (new UtilisateurModel())->parId((int) $session['id']);
		if ($compte === null || $compte['role'] !== $session['role']
			|| (int) $compte['id_etudiant'] !== (int) ($session['id_etudiant'] ?? 0)
			|| (int) $compte['id_enseignant'] !== (int) ($session['id_enseignant'] ?? 0)) {
			self::logout();
			self::redirect('/login');
		}
	}

	/**
	 * Remplit la session à partir d'une ligne de la table utilisateur.
	 *
	 * @param array<string, mixed> $utilisateur
	 */
	public static function login(array $utilisateur): void
	{
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}

		// Nouvel identifiant de session à la connexion (fixation de session)
		session_regenerate_id(true);

		$_SESSION['user'] = [
			'id'          => (int) $utilisateur['id_utilisateur'],
			'role'        => (string) $utilisateur['role'],
			'login'       => (string) $utilisateur['nom_utilisateur'],
			'nom_affiche' => (string) ($utilisateur['nom_affiche'] ?? ''),
			'id_etudiant' => ($utilisateur['id_etudiant'] ?? null) === null
				? null
				: (int) $utilisateur['id_etudiant'],
			'id_enseignant' => ($utilisateur['id_enseignant'] ?? null) === null
				? null
				: (int) $utilisateur['id_enseignant'],
		];
	}

	/** Détruit la session et le cookie de session. */
	public static function logout(): void
	{
		if (session_status() !== PHP_SESSION_ACTIVE) {
			return;
		}

		$_SESSION = [];

		$params = session_get_cookie_params();
		setcookie(session_name(), '', [
			'expires'  => time() - 42000,
			'path'     => $params['path'],
			'domain'   => $params['domain'],
			'secure'   => $params['secure'],
			'httponly' => $params['httponly'],
			'samesite' => $params['samesite'] ?? 'Lax',
		]);

		session_destroy();
	}

	/** Espace d'accueil selon le rôle (redirection après connexion). */
	public static function home(string $role): string
	{
		return match ($role) {
			'ADMIN'      => '/',
			'ENSEIGNANT' => '/enseignant/notes/ajouter',
			'ETUDIANT'   => '/mon-espace',
			default      => '/login',
		};
	}

	/** Redirige puis arrête le traitement de la requête. */
	public static function redirect(string $url): void
	{
		Flight::redirect($url);
		exit;
	}

	/** Visiteur sans session : retour à la connexion (RG21). */
	public static function requireLogin(): void
	{
		if (self::check() === false) {
			self::redirect('/login');
		}
	}

	/** Rôle non autorisé : page 403 (RG25). */
	public static function requireRole(string ...$roles): void
	{
		self::requireLogin();

		if (in_array(self::role(), $roles, true) === false) {
			self::forbidden();
		}
	}

	/** Réponse 403 dans le layout commun. */
	public static function forbidden(): void
	{
		// exit plus bas empêche Flight d'envoyer la réponse : on pose le code ici
		http_response_code(403);
		Flight::response()->status(403);
		View::page('errors/403', [], 'Accès interdit');
		exit;
	}
}
