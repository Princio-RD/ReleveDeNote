<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\models\LoginAttemptModel;
use app\models\InvitationModel;
use app\models\UtilisateurModel;
use app\utils\View;
use Flight;

/**
 * Connexion et déconnexion (TODO.md 4.0, RG19, RG21).
 */
class AuthController extends Controller
{
	public function formulaireActivation(): void
	{
		if (Auth::check()) {
			Auth::redirect('/verification');
		}
		Flight::response()->header('Cache-Control', 'no-store');
		View::page('activation', [], 'Activer un compte étudiant');
	}

	public function activer(): void
	{
		if (Auth::check()) {
			Auth::redirect(Auth::home((string) Auth::role()));
		}
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$code = trim((string) ($_POST['code'] ?? ''));
		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		if (filter_var($login, FILTER_VALIDATE_EMAIL) !== false) {
			$login = strtolower($login);
		}
		$motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
		if (!preg_match('/\A[a-f0-9]{48}\z/', $code) || $login === '' || strlen($login) > 254
			|| strlen($motDePasse) < 8 || strlen($motDePasse) > 72
			|| filter_var($login, FILTER_VALIDATE_EMAIL) === false
			|| !(new InvitationModel())->activer($code, $login, password_hash($motDePasse, PASSWORD_DEFAULT))) {
			flash_input(['nom_utilisateur' => $login]);
			flash('error', 'Vérifiez le code, saisissez une adresse e-mail disponible et un mot de passe de 8 à 72 octets.');
			redirect_to('/activer');
		}

		$model = new UtilisateurModel();
		$utilisateur = $model->parLogin($login);
		if ($utilisateur === null) {
			throw new \RuntimeException('Le compte vient d’être activé mais reste introuvable.');
		}
		(new EmailVerificationModel())->demander((int) $utilisateur['id_utilisateur'], $login);
		Auth::login($utilisateur + $model->coordonnees((int) $utilisateur['id_utilisateur']));
		flash('success', 'Compte activé. Confirmez votre adresse avec le lien simulé dans app/log/email-verification.log.');
		redirect_to('/verification');
	}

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
		if (filter_var($login, FILTER_VALIDATE_EMAIL) !== false) {
			$login = strtolower($login);
		}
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

		$model = new UtilisateurModel();
		$utilisateur = $model->parLogin($login);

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
		Auth::login($utilisateur + $model->coordonnees((int) $utilisateur['id_utilisateur']));
		$verification = new EmailVerificationModel();
		Auth::redirect($verification->estVerifie((int) $utilisateur['id_utilisateur'])
			? Auth::home((string) Auth::role())
			: '/verification');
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
