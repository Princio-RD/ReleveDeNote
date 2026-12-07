<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\LoginAttemptModel;
use app\models\UtilisateurModel;
use app\utils\View;
use Flight;

/**
 * Connexion et déconnexion (TODO.md 4.0, RG19, RG21).
 */
class AuthController extends Controller
{
	public function formulaire(): void
	{
		if (Auth::check() === true) {
			Auth::redirect(Auth::home((string) Auth::role()));
		}

		View::page('login', ['error' => null, 'login' => ''], 'Connexion');
	}

	public function connexion(): void
	{
		if (Auth::check() === true) {
			Auth::redirect(Auth::home((string) Auth::role()));
		}

		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

		if (csrf_check() === false) {
			$this->erreur('Formulaire expiré, merci de réessayer.', $login, 422);
			return;
		}

		if ($login === '' || $motDePasse === '') {
			$this->erreur('Veuillez renseigner votre identifiant et votre mot de passe.', $login, 422);
			return;
		}

		$ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
		$tentatives = new LoginAttemptModel();
		$delai = $tentatives->blockedFor($ipAddress, $login);
		if ($delai > 0) {
			Flight::response()->header('Retry-After', (string) $delai);
			$this->erreur('Trop de tentatives. Réessayez dans quelques minutes.', $login, 429);
			return;
		}

		$utilisateur = (new UtilisateurModel())->parLogin($login);

		// Message neutre : on n'indique pas si l'identifiant existe (RG19)
		if ($utilisateur === null || password_verify($motDePasse, (string) $utilisateur['mdp']) === false) {
			$delai = $tentatives->recordFailure($ipAddress, $login);
			if ($delai > 0) {
				Flight::response()->header('Retry-After', (string) $delai);
				$this->erreur('Trop de tentatives. Réessayez dans quelques minutes.', $login, 429);
				return;
			}
			$this->erreur('Identifiant ou mot de passe incorrect.', $login, 401);
			return;
		}

		$tentatives->clearPair($ipAddress, $login);
		Auth::login($utilisateur);
		Auth::redirect(Auth::home((string) Auth::role()));
	}

	public function deconnexion(): void
	{
		if (csrf_check() === false) {
			Auth::forbidden();
		}

		Auth::logout();
		Auth::redirect('/login');
	}

	private function erreur(string $message, string $login, int $statut): void
	{
		Flight::response()->status($statut);
		View::page('login', ['error' => $message, 'login' => $login], 'Connexion');
	}
}
