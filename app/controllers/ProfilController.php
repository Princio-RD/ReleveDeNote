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

		$coordonnees = (new UtilisateurModel())->coordonnees((int) Auth::id());
		View::page('profil', ['login' => Auth::user()['login']] + $coordonnees, 'Mon profil');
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
		$id = (int) Auth::id();
		$utilisateur = $model->parId($id);
		$coordonnees = $model->coordonnees($id);
		$nom = trim((string) ($_POST['nom_affiche'] ?? $coordonnees['nom_affiche']));
		$email = trim((string) ($_POST['email'] ?? $coordonnees['email']));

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
		} elseif (mb_strlen($nom) > 120) {
			$erreur = 'Le nom affiché doit comporter au maximum 120 caractères.';
		} elseif ($email !== '' && (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
			$erreur = 'Saisissez une adresse e-mail valide.';
		}

		if ($erreur !== null) {
			flash_input(['nom_utilisateur' => $login, 'nom_affiche' => $nom, 'email' => $email]);
			flash('error', $erreur);
			redirect_to('/profil');
		}

		$hache = $nouveau === '' ? null : password_hash($nouveau, PASSWORD_DEFAULT);
		$model->enregistrerProfil($id, $login, $hache, $nom, $email);

		// La session garde le login affiché dans le menu
		$_SESSION['user']['login'] = $login;
		$_SESSION['user']['nom_affiche'] = $nom;

		flash('success', 'Votre profil a été mis à jour.');
		redirect_to('/profil');
	}
}
