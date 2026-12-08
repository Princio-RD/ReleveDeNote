<?php

declare(strict_types=1);

namespace app\controllers;

use app\config\Auth;
use app\models\UtilisateurModel;
use app\utils\View;

/**
 * Profil personnel : identifiant et mot de passe de son propre compte.
 * Réservé à ADMIN et ETUDIANT (TODO.md 4.0).
 */
class ProfilController extends Controller
{
	public function afficher(): void
	{
		Auth::requireRole('ADMIN', 'ETUDIANT');

		View::page('profil', ['login' => Auth::user()['login']], 'Mon profil');
	}

	public function enregistrer(): void
	{
		Auth::requireRole('ADMIN', 'ETUDIANT');

		if (csrf_check() === false) {
			Auth::forbidden();
		}

		$login = trim((string) ($_POST['nom_utilisateur'] ?? ''));
		$actuel = (string) ($_POST['mot_de_passe_actuel'] ?? '');
		$nouveau = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
		$confirmation = (string) ($_POST['confirmation'] ?? '');

		$model = new UtilisateurModel();
		$utilisateur = $model->parId((int) Auth::id());

		$erreur = null;

		if ($login === '' || $actuel === '') {
			$erreur = 'L\'identifiant et le mot de passe actuel sont obligatoires.';
		} elseif ($utilisateur === null || password_verify($actuel, (string) $utilisateur['mdp']) === false) {
			$erreur = 'Le mot de passe actuel est incorrect.';
		} elseif ($nouveau !== '' && strlen($nouveau) < 8) {
			$erreur = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
		} elseif ($nouveau !== $confirmation) {
			$erreur = 'Les deux nouveaux mots de passe ne correspondent pas.';
		} elseif ($model->loginPris($login, (int) Auth::id()) === true) {
			$erreur = 'Cet identifiant est déjà utilisé par un autre compte.';
		}

		if ($erreur !== null) {
			flash_input(['nom_utilisateur' => $login]);
			flash('error', $erreur);
			redirect_to('/profil');
		}

		$hache = $nouveau === '' ? null : password_hash($nouveau, PASSWORD_DEFAULT);
		$model->modifier((int) Auth::id(), $login, $hache);

		// La session garde le login affiché dans le menu
		$_SESSION['user']['login'] = $login;

		flash('success', 'Votre profil a été mis à jour.');
		redirect_to('/profil');
	}
}
