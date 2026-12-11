<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\EmailVerificationModel;
use app\utils\View;
use Flight;

final class EmailVerificationController
{
	public function attente(): void
	{
		Auth::requireLogin();
		$model = new EmailVerificationModel();
		$idUtilisateur = (int) Auth::id();
		View::page('verification', [
			'profile' => $model->profile($idUtilisateur),
			'estVerifie' => $model->estVerifie($idUtilisateur),
		], 'Vérification de l’adresse e-mail');
	}

	public function demander(): void
	{
		Auth::requireLogin();
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$email = trim((string) ($_POST['email'] ?? ''));
		if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			flash_input(['email' => $email]);
			flash('error', 'Saisissez une adresse e-mail valide.');
			redirect_to('/verification');
		}
		$email = strtolower($email);

		$resultat = (new EmailVerificationModel())->demander((int) Auth::id(), $email);
		if ($resultat['status'] === 'sent') {
			flash('success', 'Lien simulé envoyé. Consultez app/log/email-verification.log.');
		} elseif ($resultat['status'] === 'wait') {
			flash('error', 'Une demande vient d’être envoyée. Réessayez dans ' . $resultat['wait'] . ' secondes.');
		} elseif ($resultat['status'] === 'address_taken') {
			flash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
		} elseif ($resultat['status'] === 'cancelled') {
			flash('success', 'La demande de changement d’adresse a été annulée.');
		} else {
			flash('success', 'Cette adresse e-mail est déjà vérifiée.');
		}
		redirect_to('/verification');
	}

	public function formulaireLien(): void
	{
		$this->protegerLien();
		$token = $_GET['token'] ?? '';
		$token = is_string($token) ? $token : '';
		$profile = (new EmailVerificationModel())->utilisateurDuJeton($token);
		if ($profile === null) {
			Flight::response()->status(410);
		}
		View::page('verification-lien', [
			'valide' => $profile !== null,
			'token' => $profile === null ? '' : $token,
			'email' => $profile['email'] ?? '',
		], 'Confirmer l’adresse e-mail');
	}

	public function confirmer(): void
	{
		$this->protegerLien();
		if (!csrf_check()) {
			Auth::forbidden();
		}

		$token = $_POST['token'] ?? '';
		$token = is_string($token) ? $token : '';
		$resultat = (new EmailVerificationModel())->confirmer($token);
		if ($resultat === null) {
			Flight::response()->status(410);
			View::page('verification-lien', [
				'valide' => false,
				'token' => '',
				'email' => '',
			], 'Confirmer l’adresse e-mail');
			return;
		}
		if ($resultat['status'] === 'address_taken') {
			flash('error', 'Cette adresse e-mail a été utilisée par un autre compte. Demandez un nouveau lien avec une autre adresse.');
			Auth::redirect(Auth::check() ? '/verification' : '/login');
		}

		flash('success', 'Adresse e-mail vérifiée.');
		Auth::redirect(Auth::check() ? Auth::home((string) Auth::role()) : '/login');
	}

	private function protegerLien(): void
	{
		\Tracy\Debugger::$showBar = false;
		Flight::response()->header('Cache-Control', 'no-store');
		Flight::response()->header('Referrer-Policy', 'no-referrer');
	}
}
