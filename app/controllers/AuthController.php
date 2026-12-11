<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\models\LoginAttemptModel;
use app\models\InvitationModel;
use app\models\JournalModel;
use app\models\ReinitialisationModel;
use app\models\UtilisateurModel;
use app\utils\View;
use Flight;

/**
 * Connexion et déconnexion (TODO.md 4.0, RG19, RG21).
 */
class AuthController extends Controller
{
	public function formulaireOubli(): void
	{
		$this->protegerPageReinitialisation();
		View::page('mot-de-passe-oublie', [], 'Mot de passe oublié');
	}

	public function demanderReinitialisation(): void
	{
		$this->protegerPageReinitialisation();
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$email = $_POST['email'] ?? '';
		$email = is_string($email) ? strtolower(trim($email)) : '';
		if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
			flash('error', 'Saisissez une adresse e-mail valide.');
			redirect_to('/mot-de-passe-oublie');
		}

		$jeton = (new ReinitialisationModel())->demander($email, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
		if ($jeton !== null) {
			$dossier = dirname((string) Flight::get('scolaris.db_path'));
			$chemin = '/reinitialiser-mot-de-passe?jeton=' . $jeton;
			$message = gmdate(DATE_ATOM) . ' ' . $email . ' ' . $chemin . PHP_EOL;
			if (@file_put_contents($dossier . DIRECTORY_SEPARATOR . 'courriels-reinitialisation.log', $message, FILE_APPEND | LOCK_EX) === false) {
				error_log('Échec de l’écriture du courriel de réinitialisation simulé.');
			}
		}

		flash('success', 'Si un compte correspond à cette adresse, un lien de réinitialisation vous sera envoyé.');
		redirect_to('/mot-de-passe-oublie');
	}

	public function formulaireReinitialisation(): void
	{
		$this->protegerPageReinitialisation();
		$jeton = $this->lireJeton($_GET['jeton'] ?? null);
		if ($jeton === null || !(new ReinitialisationModel())->estValide($jeton)) {
			$this->afficherReinitialisation(null, 'Ce lien a expiré, a déjà été utilisé ou a été remplacé.');
			return;
		}
		$this->afficherReinitialisation($jeton, null);
	}

	public function reinitialiserMotDePasse(): void
	{
		$this->protegerPageReinitialisation();
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$jeton = $this->lireJeton($_POST['jeton'] ?? null);
		$motDePasse = $_POST['mot_de_passe'] ?? null;
		$confirmation = $_POST['confirmation'] ?? null;
		if ($jeton === null) {
			$this->afficherReinitialisation(null, 'Le lien est invalide ou a expiré.');
			return;
		}
		if (!is_string($motDePasse) || strlen($motDePasse) < 8 || strlen($motDePasse) > 72
			|| str_contains($motDePasse, "\0") || $motDePasse !== $confirmation) {
			$this->afficherReinitialisation($jeton, 'Saisissez deux fois le même mot de passe de 8 à 72 octets.');
			return;
		}
		if (!(new ReinitialisationModel())->utiliser($jeton, password_hash($motDePasse, PASSWORD_DEFAULT))) {
			$this->afficherReinitialisation(null, 'Ce lien a expiré, a déjà été utilisé ou a été remplacé.');
			return;
		}

		flash('success', 'Mot de passe mis à jour. Vous pouvez vous connecter.');
		redirect_to('/login');
	}

	private function protegerPageReinitialisation(): void
	{
		\Tracy\Debugger::$showBar = false;
		Flight::response()->header('Cache-Control', 'no-store');
		Flight::response()->header('Referrer-Policy', 'no-referrer');
		if (Auth::check()) {
			Auth::redirect(Auth::home((string) Auth::role()));
		}
	}

	private function lireJeton(mixed $jeton): ?string
	{
		return is_string($jeton) && preg_match('/\A[a-f0-9]{64}\z/', $jeton) ? $jeton : null;
	}

	private function afficherReinitialisation(?string $jeton, ?string $erreur): void
	{
		if ($erreur !== null) {
			Flight::response()->status(422);
		}
		View::page('reinitialiser-mot-de-passe', compact('jeton', 'erreur'), 'Réinitialiser le mot de passe');
	}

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
		$model = new UtilisateurModel();
		if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
			$utilisateur = $model->compteParEmail($login);
			if ($utilisateur === null) {
				$nouveauCompte = $model->parLogin($login);
				$utilisateur = ($nouveauCompte['email'] ?? null) === '' ? $nouveauCompte : null;
			}
		} else {
			$utilisateur = $model->parLogin($login);
		}
		$identifiantCompte = $utilisateur['nom_utilisateur'] ?? $login;
		$tentatives = new LoginAttemptModel();
		$delai = $tentatives->blockedFor($ipAddress, $identifiantCompte);
		if ($delai > 0) {
			Flight::response()->header('Retry-After', (string) $delai);
			$this->erreur('Trop de tentatives. Réessayez dans quelques minutes.', $login, 429);
			return;
		}

		// Message neutre : on n'indique pas si l'identifiant existe (RG19)
		if ($utilisateur === null || password_verify($motDePasse, (string) $utilisateur['mdp']) === false) {
			(new JournalModel())->connexionEchouee($utilisateur === null ? null : (int) $utilisateur['id_utilisateur']);
			$delai = $tentatives->recordFailure($ipAddress, $identifiantCompte);
			if ($delai > 0) {
				Flight::response()->header('Retry-After', (string) $delai);
				$this->erreur('Trop de tentatives. Réessayez dans quelques minutes.', $login, 429);
				return;
			}
			$this->erreur('Identifiant ou mot de passe incorrect.', $login, 401);
			return;
		}

		$tentatives->clearPair($ipAddress, $identifiantCompte);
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
